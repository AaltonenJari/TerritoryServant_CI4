<?php

namespace App\Controllers;

use App\Models\MaintenanceModel;
use App\Models\EventModel;
use App\Models\TerritoryModel;

use App\Libraries\UndoRedoStack;

class MaintenanceController extends BaseController
{
    protected $maintenanceModel;
    protected $eventModel;
    protected $territoryModel;

    protected $undoRedoStack;
    protected $stackKey;

	public function initController(
		\CodeIgniter\HTTP\RequestInterface $request,
		\CodeIgniter\HTTP\ResponseInterface $response,
		\Psr\Log\LoggerInterface $logger
	) {
		parent::initController($request, $response, $logger);

   		helper('territory');

        $this->maintenanceModel = new MaintenanceModel();
        $this->eventModel = new EventModel();
        $this->territoryModel = new TerritoryModel();

        $this->undoRedoStack = new UndoRedoStack();
        $this->stackKey = 'undo_redo_terr_edit';
    }

    public function display(
        $sort_by = 'alue_code', 
        $sort_order = 'asc', 
        $code_sel = '0', 
        $filter = ''
    ) {
		$request = $this->request;
		$session = session();

		$sort_by = $request->getGet('sort_by') ?? $sort_by;
		$sort_order = $request->getGet('sort_order') ?? $sort_order;
		$code_sel = $request->getGet('code') ?? $code_sel;
		$filter = $request->getGet('filter') ?? $filter;

        //State variables for maintenance_view
        if (($sort_by != $session->get('sort_by')) ||
            ($sort_order != $session->get('sort_order')) ||
            ($code_sel != $session->get('code_sel')) ||
            ($filter != $session->get('filter'))) 
            {
                //Jos jokin tilamuuttuja muuttuu, poistetaan virheteksti näkyvistä
         		$session->remove('error');
            }
  
        //Tallenna näytön uusi tila
        $maintenance_view_state = array(
            'sort_by'         => $sort_by,
            'sort_order'      => $sort_order,
            'code_sel'        => $code_sel,
            'filter'          => $filter
        );
        $session->set($maintenance_view_state);
        
        //Hakuparametrit näytölle
        $data['display_fields'] = array(
            'alue_code'		=> 'numero',
            'alue_detail'	=> 'alue_nimi',
            'alue_location'	=> 'lisätieto',
            'alue_taloudet'	=> 'koko',
            'event_count'	=> 'poisto'
        );
        
        //Hakuparametrit kantaan
        $data['database_fields'] = array(
            'alue_code'		=> 'numero',
            'alue_detail'	=> 'alue_nimi',
            'alue_location'	=> 'lisätieto',
            'alue_taloudet'	=> 'koko',
            'alue_group'	=> 'ryhma',
            'event_count'	=> 'määrä'
        );
        
        //Hae tiedot
        $results = $this->maintenanceModel->search($data['database_fields'], $sort_by, $sort_order, $code_sel);
        //Tiedot näytölle sopiviksi
        $data['alueet'] = $results['rows'];
        
   		$data['num_results'] = $results ? (int) $results['num_rows'] : 0;

        //Parameters back to view page
        $data['sort_by'] = $sort_by;
        $data['sort_order'] = $sort_order;
        $data['code_sel'] = $code_sel;
        $data['filter'] = $filter;
        
        //Hae aluekoodit
        $tresults = $this->eventModel->get_terr_codes();
        $data['territory_codes'] = $tresults['rows'];

        //Alusta tietorakenne undo/redo - toimintoa varten
        if (!$session->get('maintenance_initialized')) {
            // Ensimmäinen näyttökutsu: uusi tyhjä pino
            $this->undoRedoStack = new UndoRedoStack();

            $session->set('maintenance_initialized', true);
            $session->remove('error');
        } else {
            // Myöhemmät kutsut: palautetaan aikaisempi pino
            $this->loadUndoRedoStack($this->stackKey);
        }

        $data['can_undo'] = $this->undoRedoStack->can_undo();
        $data['can_redo'] = $this->undoRedoStack->can_redo();
        
        /** SERIALIZE **/
        $session->set(
            $this->stackKey,
            serialize($this->undoRedoStack)
        );

        return view('maintenance_view', $data);
    } // display

    private function loadUndoRedoStack($stackKey)
    {
        $session = session();
        $stored_stack = $session->get($stackKey);

        if (is_string($stored_stack) && $stored_stack !== '') {
            $stack = @unserialize($stored_stack);

            if ($stack instanceof UndoRedoStack) {
                $this->undoRedoStack = $stack;
                return $this->undoRedoStack;
            }
        }

        $this->undoRedoStack = new UndoRedoStack();

        return $this->undoRedoStack;
    } // loadUndoRedoStack

    public function update_status()
    {
        $request = $this->request;
        $session = session();

        $terr_nbr = $request->getGet('terr');
        $action = $request->getGet('action') ?? 'delete';
        
        $filter = $request->getGet('filter') ?? '';

        // Suodatinmuuttujan tallennus
        $session->set('filter', $filter);


        // Undo/redo-pino
        $this->loadUndoRedoStack($this->stackKey);

        // Haetaan poistettavan alueen tiedot
        $columns = [
            'alue_code',
            'alue_detail',
            'alue_location',
            'alue_taloudet',
            'alue_lastdate',
            'alue_group',
            'lainassa'
        ];

        $resultrow = $this->maintenanceModel->get_terr_row_by_code(
            $columns,
            $terr_nbr
        );

        $new_group = $action == 'delete'
            ? '99'
            : $resultrow['alue_group'];

        // Undo/redo-tiedot
        $terr_data_old = [
            'alue_detail' => $resultrow['alue_detail'],
            'alue_location' => $resultrow['alue_location'],
            'alue_taloudet' => $resultrow['alue_taloudet'],
            'alue_lastdate' => $resultrow['alue_lastdate'],
            'alue_group' => $resultrow['alue_group'],
            'lainassa' => $resultrow['lainassa']
        ];

        $terr_data_new = [
            'alue_detail' => $resultrow['alue_detail'],
            'alue_location' => $resultrow['alue_location'],
            'alue_taloudet' => $resultrow['alue_taloudet'],
            'alue_lastdate' => $resultrow['alue_lastdate'],
            'alue_group' => $new_group,
            'lainassa' => $resultrow['lainassa']
        ];

        $terr_edit_info = [
            'operation' => 'edit',
            'key' => $terr_nbr,
            'data_old' => $terr_data_old,
            'data_new' => $terr_data_new
        ];

        // Päivityksen tiedot muistiin
        $this->undoRedoStack->execute($terr_edit_info);

        $session->set(
            $this->stackKey,
            serialize($this->undoRedoStack)
        );

        // Suorita oikea toimenpide
        $this->maintenanceModel->set_terr_status($terr_nbr, $action);

        $session->setFlashdata(
            'success',
            'Alueen ' . $terr_nbr . ' tila muutettu.'
        );

        // Palataan samaan näkymätilaan
        return redirect()->to(
            base_url('maintenance') .
            '?sort_by=' . urlencode($session->get('sort_by')) .
            '&sort_order=' . urlencode($session->get('sort_order')) .
            '&code=' . urlencode($session->get('code_sel')) .
            '&filter=' . urlencode($filter)
        );
    } // update_status

    public function check_update($terr_code_group = 'A', $filter = '')
    {
        $session = session();
		$request = $this->request;

        //Jos aluekoodivalitsin hakee kaikki alueet, haetaan ryhmä 'A'
        if ($terr_code_group == '0') {
            $terr_code_group = 'A';
        }

        $filter = $request->getPost('filter') ?? $filter;

        // Suodatinmuuttujan tallennus
        $session->set('filter', $filter);

        $action = $request->getPost('action');

        switch ($action) {
            case "Päivitä":
            case "Update":
                return $this->update_rows();
                
            case "Lisää":
            case "Add":
                return $this->insert($terr_code_group);
                
            case "Undo":
                return $this->undo();

            case "Redo":
                return $this->redo();
                
            default:
                $msg = "Tunnistamaton toiminto.";
                $num_vars = count( explode( '###', http_build_query($_POST, '', '###') ) );
                $max_num_vars = ini_get('max_input_vars');
                if ($num_vars > $max_num_vars) {
                    $msg .= " Input-parametreja on enemmän kuin " . $max_num_vars;
                }
                $session->setFlashdata('error', $msg);
                
                //Palataan päänäytölle siinä tilassa, kuin se oli ennen päivitystä
                return redirect()->to(
                    base_url('maintenance') .
                    '?sort_by=' . urlencode($session->get('sort_by')) .
                    '&sort_order=' . urlencode($session->get('sort_order')) .
                    '&code=' . urlencode($session->get('code_sel')) .
                    '&filter=' . urlencode($filter)
                );

        } // switch
        
        return;
    } // check_update

    private function update_rows()
    {
        $request = $this->request;
        $session = session();

        // Uudet arvot
        $field_alue_details = $request->getPost('alue_detail') ?? [];
        $field_alue_locations = $request->getPost('alue_location') ?? [];
        $field_alue_taloudet = $request->getPost('alue_taloudet') ?? [];

        // Vanhat arvot
        $field_alue_codes = $request->getPost('alue_code_old') ?? [];
        $field_old_alue_details = $request->getPost('alue_detail_old') ?? [];
        $field_old_alue_locations = $request->getPost('alue_location_old') ?? [];
        $field_old_alue_taloudet = $request->getPost('alue_taloudet_old') ?? [];

        // Undo/redo-pino
        $this->loadUndoRedoStack($this->stackKey);

        $updated_rows = 0;
        foreach ($field_alue_codes as $i => $terr_code) {

            // Tarkistetaan, onko rivin tietoja muutettu.
            if (
                $field_alue_details[$i] !== $field_old_alue_details[$i] ||
                $field_alue_locations[$i] !== $field_old_alue_locations[$i] ||
                $field_alue_taloudet[$i] !== $field_old_alue_taloudet[$i]
            ) {

                // Uudet tiedot tietokantaan
                $update_data = [
                    'alue_detail' => $field_alue_details[$i],
                    'alue_location' => $field_alue_locations[$i],
                    'alue_taloudet' => $field_alue_taloudet[$i]
                ];

                $this->maintenanceModel->update_territory(
                    $update_data,
                    $terr_code
                );

                // Vanhat tiedot undo-toimintoa varten
                $terr_data_old = [
                    'alue_detail' => $field_old_alue_details[$i],
                    'alue_location' => $field_old_alue_locations[$i],
                    'alue_taloudet' => $field_old_alue_taloudet[$i],
                    'alue_lastdate' => '',
                    'alue_group' => '',
                    'lainassa' => ''
                ];

                // Uudet tiedot redo-toimintoa varten
                $terr_data_new = [
                    'alue_detail' => $field_alue_details[$i],
                    'alue_location' => $field_alue_locations[$i],
                    'alue_taloudet' => $field_alue_taloudet[$i],
                    'alue_lastdate' => '',
                    'alue_group' => '',
                    'lainassa' => ''
                ];

                $terr_edit_info = [
                    'operation' => 'edit',
                    'key' => $terr_code,
                    'data_old' => $terr_data_old,
                    'data_new' => $terr_data_new
                ];

                // Päivityksen tiedot undo/redo-pinoon
                $this->undoRedoStack->execute($terr_edit_info);
                $updated_rows++;
            }
        }

        // Tallennetaan undo/redo-pino
        $session->set(
            $this->stackKey,
            serialize($this->undoRedoStack)
        );

        if ($updated_rows === 0) {
            $session->setFlashdata('info', 'Muutoksia ei tehty. Päivitettävää ei löytynyt.');
        } else {
            if ($updated_rows === 1) {
                $session->setFlashdata(
                    'success',
                    $updated_rows . ' rivi päivitetty.'
                );
            } else {
                $session->setFlashdata(
                    'success',
                    $updated_rows . ' riviä päivitetty.'
                );
            }
        }

        // Palataan ylläpitonäkymään
        return redirect()->to(
            base_url('maintenance') . '?' . http_build_query([
                'sort_by' => $session->get('sort_by'),
                'sort_order' => $session->get('sort_order'),
                'code' => $session->get('code_sel'),
                'filter' => $session->get('filter') ?? ''
            ])
        );
    } // update_rows

    public function check_insert()
    {
        $session = session();
        $request = $this->request;

        $action = $request->getPost('action');

        switch ($action) {
            case "Lisää":
                // Aluekoodi on pakollinen.
                $rules = [
                    'alue_code' => [
                        'label' => 'Alueen numero',
                        'rules' => 'required',
                        'errors' => [
                           'required' => 'Alueen numero ei saa olla tyhjä.'
                        ]
                    ]
                ];

                if (!$this->validate($rules)) {
                    $session->setFlashdata(
                        'error',
                        $this->validator->getError('alue_code')
                    );
                    return $this->insert($session->get('code_sel'));
                }

                $alue_code = trim($request->getPost('alue_code'));
                $alue_detail = trim($request->getPost('alue_detail') ?? '');
                $alue_location = trim($request->getPost('alue_location') ?? '');

                // Nimi ja lisätieto eivät saa olla molemmat tyhjiä.
                if ($alue_detail === '' && $alue_location === '') {
                    $session->setFlashdata(
                        'error',
                        'Alueen nimi ja lisätieto ovat kumpikin tyhjiä.'
                    );
                    return $this->insert($session->get('code_sel'));
                }

                // Tarkistetaan, onko alue jo tietokannassa.
                if ($this->maintenanceModel->territory_exists($alue_code)) {
                    $msg = "Ei voi lisätä. Alue " .
                        $alue_code . " on jo kannassa.";

                    $session->setFlashdata('error', $msg);

                    return $this->insert($session->get('code_sel'));
                }

                // Tiedot ovat kunnossa.
                $session->remove('error');

                return $this->add();

            case "Paluu":
                $session->remove('error');

                return redirect()->to(
                    base_url('maintenance') .
                    '?sort_by=' . urlencode($session->get('sort_by')) .
                    '&sort_order=' . urlencode($session->get('sort_order')) .
                    '&code=' . urlencode($session->get('code_sel')) .
                    '&filter=' . urlencode($session->get('filter') ?? '')
                );

            default:
                $msg = "Tunnistamaton toiminto.";
                $num_vars = count(
                    explode('###', http_build_query($_POST, '', '###'))
                );
                $max_num_vars = ini_get('max_input_vars');

                if ($num_vars > $max_num_vars) {
                    $msg .= " Input-parametreja on enemmän kuin " .
                        $max_num_vars;
                }

                $session->setFlashdata('error', $msg);

                return $this->insert($session->get('code_sel'));
        }
    } // check_insert

    private function insert($terr_code_group = 'A')
    {
        $session = session();

        //Jos aluekoodivalitsin hakee kaikki alueet, haetaan ryhmä 'A'
        if ($terr_code_group == '0') {
            $terr_code_group = 'A';
        }
        
        $first_vacant = $this->maintenanceModel->get_first_vacant_number($terr_code_group);
            
        // Uuden alueen oletustiedot näytölle
        $data = array(
            'alue_code' => $first_vacant,
            'alue_detail' => '',
            'alue_location' => '',
            'alue_taloudet' => '30'
        );
        
        return view('terr_insert', $data);
    } // insert

    private function add()
    {
        $session = session();
        $request = $this->request;

        // Undo/redo-pino
        $this->loadUndoRedoStack($this->stackKey);
        
        //Uuden alueen oletuskäyntipäivä 5 vuotta sitten
        $endDate = new \DateTime('first day of january');
        $endDate->modify('-5 year');
        
        $insert_data = array(
            'alue_code' => $request->getPost('alue_code'),
            'alue_detail' => $request->getPost('alue_detail'),
            'alue_location' => $request->getPost('alue_location'),
            'alue_taloudet' => $request->getPost('alue_taloudet'),
            'alue_lastdate'	=> $endDate->format('Y-m-d'),
            'alue_group'	=> '5',
            'lainassa'  	=> '0'
        );
        
        //Tiedot undo/redo -toimintoa varten
        $terr_data_new = array(
            'alue_detail'	=> $request->getPost('alue_detail'),
            'alue_location'	=> $request->getPost('alue_location'),
            'alue_taloudet'	=> $request->getPost('alue_taloudet'),
            'alue_lastdate'	=> $endDate->format('Y-m-d'),
            'alue_group'	=> '5',
            'lainassa'  	=> '0'
        );
        
        $terr_edit_info = array(
            'operation'	=> 'add',
            'key'		=> $request->getPost('alue_code'),
            'data_old'	=> null,
            'data_new'	=> $terr_data_new
        );
        
        //Lisäyksen tiedot muistiin
        $this->undoRedoStack->execute($terr_edit_info);
        
        //Lisää uusi
        $this->maintenanceModel->insert_territory($insert_data);
        
        $session->set(
            $this->stackKey,
            serialize($this->undoRedoStack)
        );

        $session->setFlashdata(
            'success',
            'Alue ' . $request->getPost('alue_code') . ' lisätty.'
        );
        
        //Palataan päänäytölle siinä tilassa, kuin se oli ennen päivitystä
        return redirect()->to(
            base_url('maintenance') .
            '?sort_by=' . urlencode($session->get('sort_by')) .
            '&sort_order=' . urlencode($session->get('sort_order')) .
            '&code=' . urlencode($session->get('code_sel')) .
            '&filter=' . urlencode($session->get('filter'))
        );
    } // add

    public function delete()
    {
        $request = $this->request;
        $session = session();

        $terr_nbr = $request->getGet('terr') ?? '';
        $filter = $request->getGet('filter') ?? $request->getPost('filter') ?? '';

        // Suodatinmuuttujan tallennus
        $session->set('filter', $filter);
        
        // Undo/redo-pino
        $this->loadUndoRedoStack($this->stackKey);
        
        // Haetaan poistettavan alueen tiedot
        $columns = array(
            'alue_code',
            'alue_detail',
            'alue_location',
            'alue_taloudet',
            'alue_lastdate',
            'alue_group',
            'lainassa'
        );
        $resultrow = $this->maintenanceModel->get_terr_row_by_code(
            $columns,
            $terr_nbr
        );
        
        // Undo/redo-tiedot
        $terr_data_old = array(
            'alue_detail'	=> $resultrow['alue_detail'],
            'alue_location'	=> $resultrow['alue_location'],
            'alue_taloudet'	=> $resultrow['alue_taloudet'],
            'alue_lastdate'	=> $resultrow['alue_lastdate'],
            'alue_group'	=> $resultrow['alue_group'],
            'lainassa'  	=> $resultrow['lainassa']
        );
        
        $terr_edit_info = array(
            'operation'	=> 'delete',
            'key'		=> $terr_nbr,
            'data_old'	=> $terr_data_old,
            'data_new'	=> null
        );
        
        
        // Päivityksen tiedot muistiin
        $this->undoRedoStack->execute($terr_edit_info);

        $session->set(
            $this->stackKey,
            serialize($this->undoRedoStack)
        );

        //Poista tietue
        $this->maintenanceModel->delete_territory($terr_nbr);

        $session->setFlashdata(
            'success',
            'Alue ' . $terr_nbr . ' poistettu.'
        );
        
        //Palataan päänäytölle siinä tilassa, kuin se oli ennen päivitystä
        return redirect()->to(
            base_url('maintenance') .
            '?sort_by=' . urlencode($session->get('sort_by')) .
            '&sort_order=' . urlencode($session->get('sort_order')) .
            '&code=' . urlencode($session->get('code_sel')) .
            '&filter=' . urlencode($session->get('filter'))
        );
    } // delete

    private function undo() 
    {
        $session = session();
        
        // Undo/redo-pino
        $this->loadUndoRedoStack($this->stackKey);

        if ($this->undoRedoStack->can_undo()) {
            $edit_info_data = $this->undoRedoStack->undo();
            
            switch ($edit_info_data['operation']) {
                case "edit":
                    //Peru muutos
                    $update_data = array(
                      'alue_detail' => $edit_info_data['data_old']['alue_detail'],
                      'alue_location' => $edit_info_data['data_old']['alue_location'],
                      'alue_taloudet' => $edit_info_data['data_old']['alue_taloudet'],
                      'alue_group'	=> $edit_info_data['data_old']['alue_group']
                    );
                    $this->maintenanceModel->update_territory($update_data, $edit_info_data['key']);
                    $info_message = 'Alueen ' . $edit_info_data['key'] . ' muutos peruttu.';
                    break;
                    
                case "add":
                    //Poista lisätty alue
                    $this->maintenanceModel->delete_territory($edit_info_data['key']);
                    $info_message = 'Alueen ' . $edit_info_data['key'] . ' lisäys peruttu.';
                    break;
                    
                case "delete":
                    //Lisää poistettu alue
                    $insert_data = array(
                      'alue_code' => $edit_info_data['key'],
                      'alue_detail' => $edit_info_data['data_old']['alue_detail'],
                      'alue_location' => $edit_info_data['data_old']['alue_location'],
                      'alue_taloudet' => $edit_info_data['data_old']['alue_taloudet'],
                      'alue_lastdate'	=> $edit_info_data['data_old']['alue_lastdate'],
                      'alue_group'	=> $edit_info_data['data_old']['alue_group'],
                      'lainassa'  	=> $edit_info_data['data_old']['lainassa']
                    );
                    $this->maintenanceModel->insert_territory($insert_data);
                    $info_message = 'Alue ' . $edit_info_data['key'] . ' palautettu.';
                    break;
                    
                default:
                    break;
            } // switch

            $session->setFlashdata(
                'success', $info_message 
            );
        } else {
            $session->setFlashdata("error", "Can't undo.");
        }
        
        $session->set(
            $this->stackKey,
            serialize($this->undoRedoStack)
        );
       
        //Palataan päänäytölle siinä tilassa, kuin se oli ennen päivitystä
        return redirect()->to(
            base_url('maintenance') .
            '?sort_by=' . urlencode($session->get('sort_by')) .
            '&sort_order=' . urlencode($session->get('sort_order')) .
            '&code=' . urlencode($session->get('code_sel')) .
            '&filter=' . urlencode($session->get('filter'))
        );
    } // undo

    private function redo()
    {
        $session = session();
        
        // Undo/redo-pino
        $this->loadUndoRedoStack($this->stackKey);

        if ($this->undoRedoStack->can_redo()) {
            $edit_info_data = $this->undoRedoStack->redo();
            
            switch ($edit_info_data['operation']) {
                case "edit":
                    //Palauta muutos
                    $update_data = array(
                       'alue_detail' => $edit_info_data['data_new']['alue_detail'],
                       'alue_location' => $edit_info_data['data_new']['alue_location'],
                       'alue_taloudet' => $edit_info_data['data_new']['alue_taloudet'],
                       'alue_group'	=> $edit_info_data['data_new']['alue_group'],
                    );
                    $this->maintenanceModel->update_territory($update_data, $edit_info_data['key']);
                    $info_message = 'Alueen ' . $edit_info_data['key'] . ' muutos palautettu.';
                    break;
                    
                case "add":
                    $insert_data = array(
                       'alue_code' => $edit_info_data['key'],
                       'alue_detail' => $edit_info_data['data_new']['alue_detail'],
                       'alue_location' => $edit_info_data['data_new']['alue_location'],
                       'alue_taloudet' => $edit_info_data['data_new']['alue_taloudet'],
                       'alue_lastdate'	=> $edit_info_data['data_new']['alue_lastdate'],
                       'alue_group'	=> $edit_info_data['data_new']['alue_group'],
                       'lainassa'  	=> $edit_info_data['data_new']['lainassa']
                    );
                    $this->maintenanceModel->insert_territory($insert_data);
                    $info_message = 'Alue ' . $edit_info_data['key'] . ' lisätty uudelleen.';
                    break;
                    
                case "delete":
                    $this->maintenanceModel->delete_territory($edit_info_data['key']);
                    $info_message = 'Alue ' . $edit_info_data['key'] . ' poistettu.';
                    break;
                    
                default:
                    break;
            } // switch

            $session->setFlashdata(
                'success', $info_message 
            );            
        } else {
            $session->setFlashdata("error", "Can't redo.");
        }
        
        $session->set(
            $this->stackKey,
            serialize($this->undoRedoStack)
        );
        
        //Palataan päänäytölle siinä tilassa, kuin se oli ennen päivitystä
        return redirect()->to(
            base_url('maintenance') .
            '?sort_by=' . urlencode($session->get('sort_by')) .
            '&sort_order=' . urlencode($session->get('sort_order')) .
            '&code=' . urlencode($session->get('code_sel')) .
            '&filter=' . urlencode($session->get('filter'))
        );
    } // redo

}
