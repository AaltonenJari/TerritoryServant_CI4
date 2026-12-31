<?php

namespace App\Controllers;

use App\Models\PersonModel;
use App\Models\GroupModel;

use App\Libraries\UndoRedoStack;

class PersonController extends BaseController
{
    protected $personModel;
    protected $groupModel;

    protected $undoRedoStack;
    protected $stackKey;

    public function initController(
		\CodeIgniter\HTTP\RequestInterface $request,
		\CodeIgniter\HTTP\ResponseInterface $response,
		\Psr\Log\LoggerInterface $logger
	) {
		parent::initController($request, $response, $logger);

   		helper('territory');

        $this->personModel = new PersonModel();
        $this->groupModel = new GroupModel();

        $this->undoRedoStack = new UndoRedoStack();
        $this->stackKey = 'undo_redo_terr_edit';
    }

    public function display(
        $sort_by = 'person_lastname', 
        $sort_order = 'asc', 
        $group_limit_sel = '0', 
        $filter = ''
    ) {
   		$request = $this->request;
		$session = session();

		$sort_by = $request->getGet('sort_by') ?? $sort_by;
        $sort_order = $request->getGet('sort_order') ?? $sort_order;
        $group_limit_sel = $request->getGet('group_limit_sel') ?? $group_limit_sel;
        $filter = $request->getGet('filter') ?? $filter;

        //State variables for person_view
        if (($sort_by !=  $session->get('sort_by')) ||
            ($sort_order !=  $session->get('sort_order')) ||
            ($group_limit_sel !=  $session->get('group_limit_sel')) ||
            ($filter != $session->get('filter'))) 
            {
                //Jos jokin tilamuuttuja muuttuu, poistetaan virheteksti näkyvistä
                $session->remove('error');
            }

        //Tallenna näytön uusi tila
        $person_view_state_data = array(
            'sort_by'         => $sort_by,
            'sort_order'      => $sort_order,
            'group_limit_sel' => $group_limit_sel,
            'filter'          => $filter
        );
        $session->set($person_view_state_data);
        
        //Hakuparametrit näytölle
        $data['display_fields'] = array(
            'person_id'		=> 'tunnus',
            'person_name'		=> 'etunimi',
            'person_lastname'	=> 'sukunimi',
            'person_group'	=> 'ryhmä',
            'person_leader'	=> 'ryhmänvalvoja',
            'person_show'	=> 'näytetään',
            'person_count'	=> 'poisto'
        );
        
        //Hakuparametrit kantaan
        $data['database_fields'] = array(
            'person_id'		=> 'tunnus',
            'person_name'		=> 'etunimi',
            'person_lastname'	=> 'sukunimi',
            'person_group'	=> 'palvelusryhmä',
            'group_name'	=> 'ryhmänimi',
            'person_leader'	=> 'ryhmänvalvoja',
            'person_show'	=> 'näytetään',
            'person_count'	=> 'määrä'
        );

        //Hae tiedot
        $results = $this->personModel->search($data['database_fields'], $sort_by, $sort_order, $group_limit_sel);
        //Tiedot näytölle sopiviksi
        $data['persons'] = $results['rows'];
        
        $data['num_results'] = $results ? (int) $results['num_rows'] : 0;
        
        //Parameters back to view page
        $data['sort_by'] = $sort_by;
        $data['sort_order'] = $sort_order;
        $data['group_limit_sel'] = $group_limit_sel;
        $data['filter'] = $filter;
        
        //Hae ryhmien nimet
        $group_fields = array(
            'group_id'		=> 'tunnus',
            'group_name'	=> 'Ryhmän nimi'
        );
        $group_results = $this->groupModel->search($group_fields, 'group_id', 'ASC');
        
        //Muokkaa haetut tiedot näytölle sopiviksi
        $data['groups'] = $group_results['rows'];
        $data['group_options'] = $this->create_group_options($group_results);

        //Rajoitin valitsimen koodit
        $group_limit_codes = array();
        $group_limit_codes['Kaikki'] = '0'; //Kaikki
        $group_limit_codes['Aktiiviset'] = 'A'; //Kaikki paitsi ei-aktiiviset
        $group_limit_codes['Ryhmissä'] = 'B'; //Kaikki paitsi ei-aktiiviset ja ne joilla ei ryhmää
        $group_limit_codes['Ei-aktiiviset'] = 'X'; //ei-aktiiviset 
        
        foreach ($group_results['rows'] as $group_row) {
            $name_delim = ' = ';
            $key = $group_row->group_id . $name_delim . $group_row->group_name;
            $group_limit_codes[$key] = $group_row->group_id;
        }
        $data['group_limit_codes'] = $group_limit_codes;
        
        //Ryhmänvalvoja-valitsin
        $overseers = array(
            '0'		=> ' ',
            '1'		=> 'Ryhmänvalvoja',
            '2'	    => 'Ryhmänvalvojan apulainen'
        );
        $data['overseers'] = $overseers;
        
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
                
        return view('person_view', $data);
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

    private function create_group_options($group_results)
    {
        $group_options = [];
        $group_options['0'] = '0 = Ei aktiivinen';

        foreach ($group_results['rows'] as $group) {
            $group_options[$group->group_id] =
                $group->group_id . ' = ' . $group->group_name;
        }

        return $group_options;
    } // create_group_options

    public function check_update($filter = '')
    {
        $session = session();
		$request = $this->request;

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
                return $this->insert();
                
            case "Undo":
                return $this->undo();

            case "Redo":
                return $this->redo();
                
            default:
                $msg = "Tunnistamaton toiminto";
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
        $field_person_names = $request->getPost('person_name');
        $field_person_lastnames = $request->getPost('person_lastname');
        $field_person_groups = $request->getPost('group_id');
        $field_person_leaders = $request->getPost('person_leader');
        $field_person_shows = $request->getPost('person_show');

        // Vanhat arvot
        $field_person_ids = $request->getPost('person_id_old');
        $field_old_person_names = $request->getPost('person_name_old');
        $field_old_person_lastnames = $request->getPost('person_lastname_old');
        $field_old_person_groups = $request->getPost('group_id_old');
        $field_old_person_leaders = $request->getPost('person_leader_old');
        $field_old_person_shows = $request->getPost('person_show_old');
        
        // Undo/redo-pino
        $this->loadUndoRedoStack($this->stackKey);
        
        $updated_rows = 0;
        foreach ($field_person_ids as $i => $person_id) {

            // Tarkistetaan, onko rivin tietoja muutettu.
            if (($field_person_names[$i] != $field_old_person_names[$i]) ||
                ($field_person_lastnames[$i] != $field_old_person_lastnames[$i]) ||
                ($field_person_groups[$i] != $field_old_person_groups[$i]) ||
                ($field_person_leaders[$i] != $field_old_person_leaders[$i]) ||
                ($field_person_shows[$i] != $field_old_person_shows[$i])) {
                    
                    if ($field_person_groups[$i] == '0' || $field_person_groups[$i] == '5') {
                        //Jos ei-aktiivinen tai ei ryhmää, ei voi olla ryhmänvalvoja.
                        $field_person_leaders[$i] = '0';
                    }
                    
                    if ($field_person_shows[$i] != '0') {
                        //Kenttä 'show' voi olla joko 0 tai 1
                        $field_person_shows[$i] = '1';
                    }

                    // Uudet tiedot tietokantaan
                    $update_data = array(
                        'person_name'		=> $field_person_names[$i],
                        'person_lastname'	=> $field_person_lastnames[$i],
                        'person_group'	    => $field_person_groups[$i],
                        'person_leader' 	=> $field_person_leaders[$i],
                        'person_show'	    => $field_person_shows[$i]
                    );

                    $this->personModel->updatePerson($update_data, $person_id);
                     
                    //Tiedot undo/redo -toimintoa varten
                    $update_data_old = array(
                        'person_name'		=> $field_old_person_names[$i],
                        'person_lastname'	=> $field_old_person_lastnames[$i],
                        'person_group'	    => $field_old_person_groups[$i],
                        'person_leader' 	=> $field_old_person_leaders[$i],
                        'person_show'	    => $field_old_person_shows[$i]
                    );
                    
                    $edit_info = array(
                        'operation'	=> 'edit',
                        'key'		=> $person_id,
                        'data_old'	=> $update_data_old,
                        'data_new'	=> $update_data
                    );
                    $this->undoRedoStack->execute($edit_info);

                    //Päivityksen tiedot muistiin
                    $session->set(
                        $this->stackKey,
                        serialize($this->undoRedoStack)
                    );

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
        
        // Palataan henkilöiden ylläpitonäkymään
        return redirect()->to(
            base_url('persons') . '?' . http_build_query([
                'sort_by' => $session->get('sort_by'),
                'sort_order' => $session->get('sort_order'),
                'group_limit_sel' => $session->get('group_limit_sel'),
                'filter' => $session->get('filter') ?? ''
            ])
        );    

    } // update_rows

    public function insert()
    {
        $data = array(
            'person_name'		=> '',
            'person_lastname'	=> '',
            'person_group'	=> '5 = Ei Ryhmää',
            'person_leader'	=> '0',
            'person_show'	=> '1'
        );
        
        //Hae ryhmien nimet
        $group_fields = array(
            'group_id'		=> 'tunnus',
            'group_name'	=> 'Ryhmän nimi'
        );
        $group_results = $this->groupModel->search($group_fields, 'group_id', 'ASC');
         
        //Muokkaa haetut tiedot näytölle sopiviksi
        $data['groups'] = $this->create_group_rows($group_results);
        $data['person_group_string'] = '5 = Ei Ryhmää';

         
        $overseers = array(
            '0'		=> ' ',
            '1'		=> 'Ryhmänvalvoja',
            '2'	    => 'Ryhmänvalvojan apulainen'
        );
        $data['overseers'] = $overseers;
        $data['overseers_string'] = ' ';
         
        return view('person_insert', $data);
    } // insert

    private function create_group_rows($results)
    {
        $options = [];
        $options['inactive'] = '0 = Ei aktiivinen';

        foreach ($results['rows'] as $group) {
            $show_name = $group->group_id . ' = ' . $group->group_name;
            $options[$show_name] = $show_name;
        }

        return $options;
    } // create_group_rows

    public function check_insert()
    {
        $session = session();
        $request = $this->request;

        $action = $request->getPost('action');

        switch ($action) {
            case "Lisää":
                if ($this->verify_insert()) {
                    return $this->add();
                } else {
                    return $this->insert();
                }
                break;

            case "Paluu":
               $session->remove('error');

                return redirect()->to(
                    base_url('person_view') .
                    '?sort_by=' . urlencode($session->get('sort_by')) .
                    '&sort_order=' . urlencode($session->get('sort_order')) .
                    '&group_limit_sel=' . urlencode($session->get('group_limit_sel')) .
                    '&filter=' . urlencode($session->get('filter') ?? '')
                );
                
            default:
                $msg = "Tunnistamaton toiminto";
                $num_vars = count( explode( '###', http_build_query($_POST, '', '###') ) );
                $max_num_vars = ini_get('max_input_vars');
                if ($num_vars > $max_num_vars) {
                    $msg .= " Input-parametreja on enemmän kuin " . $max_num_vars;
                }
                $session->setFlashdata('error', $msg);
                
                return $this->insert();
                break;
        } // switch
        
        return;
    } // check_insert

    private function verify_insert()
    {
        $request = $this->request;
        $session = session();

        $person_name = trim($request->getPost('person_name') ?? '');
        $person_lastname = trim($request->getPost('person_lastname') ?? '');

        // Tarkista, että vähintään toinen nimi on annettu
        if ($person_name === '' && $person_lastname === '') {
            $session->setFlashdata(
                'error',
                'Henkilön etu- ja sukunimi ovat kumpikin tyhjiä.'
            );
            return false;
        }

        // Tarkista, onko henkilön tiedot jo kannassa
        $found = $this->personModel->get_id_by_name(
            $person_name,
            $person_lastname
        );

        if ($found >= 0) {
            if ($session->get('namePresentation') == "0") {
                $name = $person_name . ' ' . $person_lastname;
            } else {
                $name = $person_lastname . ', ' . $person_name;
            }

            $msg = 'Ei voi lisätä. Nimi ' . $name . ', on jo kannassa.';

            $session->setFlashdata('error', $msg);
            return false;
        }

        return true;
    } // verify_insert

    private function add()
    {
        $session = session();
        $request = $this->request;

        // Undo/redo-pino
        $this->loadUndoRedoStack($this->stackKey);
        
        $person_show = $request->getPost('person_show');
        if ($person_show != '0') {
            //Kenttä 'show' voi olla joko 0 tai 1
            $person_show = '1';
        }
        
        $insert_data = array(
            'person_name'		=> $request->getPost('person_name'),
            'person_lastname'	=> $request->getPost('person_lastname'),
            'person_group'	    => $request->getPost('person_group'),
            'person_leader'	    => $request->getPost('person_leader'),
            'person_show'	    => $person_show
        );
        
        //Lisää uusi
        $this->personModel->insertPerson($insert_data);
        
        //Tiedot undo/redo -toimintoa varten
        $person_id = $this->personModel->get_id_by_name($request->getPost('person_name'), $request->getPost('person_lastname'));
        
        $edit_info = array(
            'operation'	=> 'add',
            'key'		=> $person_id,
            'data_old'	=> null,
            'data_new'	=> $insert_data
        );
        
        //Lisäyksen tiedot muistiin
        $this->undoRedoStack->execute($edit_info);
        
        $session->set(
            $this->stackKey,
            serialize($this->undoRedoStack)
        );
        
        $session->setFlashdata(
            'success',
            'Henkilö ' . $request->getPost('person_name') . ' ' . $request->getPost('person_lastname') . ' lisätty.'
        );
         
        //Palataan päänäytölle siinä tilassa, kuin se oli ennen päivitystä
        return redirect()->to(
            base_url('persons') .
            '?sort_by=' . urlencode($session->get('sort_by')) .
            '&sort_order=' . urlencode($session->get('sort_order')) .
            '&group_limit_sel=' . urlencode($session->get('group_limit_sel')) .
            '&filter=' . urlencode($session->get('filter'))
        );

    } // add

    public function delete()
    {
        $request = $this->request;
        $session = session();

        $key_id = $request->getGet('id') ?? '';
        $filter = $request->getGet('filter') ?? $request->getPost('filter') ?? '';

        // Suodatinmuuttujan tallennus
        $session->set('filter', $filter);
        
        // Undo/redo-pino
        $this->loadUndoRedoStack($this->stackKey);
        
        //Haetaan poistettavan alueen tiedot
        $columns = array(
            'person_name',
            'person_lastname',
            'person_group',
            'person_leader',
            'person_show'
         );
        $resultrow = $this->personModel->get_row_by_key(
            $columns, 
            $key_id
        );
        
        // Undo/redo-tiedot
        $data_old = array(
            'person_name'	=> $resultrow['person_name'],
            'person_lastname'	=> $resultrow['person_lastname'],
            'person_group'	=> $resultrow['person_group'],
            'person_leader'	=> $resultrow['person_leader'],
            'person_show'  	=> $resultrow['person_show']
        );
        
        $edit_info = array(
            'operation'	=> 'delete',
            'key'		=> $key_id,
            'data_old'	=> $data_old,
            'data_new'	=> null
        );
        
        //Päivityksen tiedot muistiin
        $this->undoRedoStack->execute($edit_info);

        $session->set(
            $this->stackKey,
            serialize($this->undoRedoStack)
        );
        
        //Poista tietue
        $this->personModel->deletePerson($key_id);

        $session->setFlashdata(
            'success',
            'Henkilön ' . $resultrow['person_name'] . ' ' . $resultrow['person_lastname'] . ' tiedot poistettu.'
        );
        
        //Palataan päänäytölle siinä tilassa, kuin se oli ennen päivitystä
        return redirect()->to(
            base_url('persons') .
            '?sort_by=' . urlencode($session->get('sort_by')) .
            '&sort_order=' . urlencode($session->get('sort_order')) .
            '&group_limit_sel=' . urlencode($session->get('group_limit_sel')) .
            '&filter=' . urlencode($session->get('filter'))
        );

    } // delete

    public function undo() 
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
                      'person_name' => $edit_info_data['data_old']['person_name'],
                      'person_lastname' => $edit_info_data['data_old']['person_lastname'],
                      'person_group' => $edit_info_data['data_old']['person_group'],
                      'person_leader' => $edit_info_data['data_old']['person_leader'],
                      'person_show' => $edit_info_data['data_old']['person_show']
                    );
                    $this->personModel->updatePerson($update_data, $edit_info_data['key']);
                    $info_message = 'Henkilön ' . $edit_info_data['data_old']['person_name'] . ' ' . $edit_info_data['data_old']['person_lastname'] . ' muutos peruttu.';
                    break;
  
                case "add":
                    //Poista lisätty rivi
                    $person_id = $this->personModel->get_id_by_name($edit_info_data['data_new']['person_name'], $edit_info_data['data_new']['person_lastname']);
                    $this->personModel->deletePerson($person_id);
                    $info_message = 'Henkilön ' . $edit_info_data['data_new']['person_name'] . ' ' . $edit_info_data['data_new']['person_lastname'] . ' lisäys peruttu.';
                    break;
                    
                case "delete":
                    //Lisää poistettu rivi
                    $insert_data = array(
                      'person_name' => $edit_info_data['data_old']['person_name'],
                      'person_lastname' => $edit_info_data['data_old']['person_lastname'],
                      'person_group' => $edit_info_data['data_old']['person_group'],
                      'person_leader' => $edit_info_data['data_old']['person_leader'],
                      'person_show' => $edit_info_data['data_old']['person_show']
                    );
                    $this->personModel->insertPerson($insert_data);
                    $info_message = 'Henkilön ' . $edit_info_data['data_old']['person_name'] . ' ' . $edit_info_data['data_old']['person_lastname'] . ' tiedot palautettu.';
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
            base_url('persons') .
            '?sort_by=' . urlencode($session->get('sort_by')) .
            '&sort_order=' . urlencode($session->get('sort_order')) .
            '&group_limit_sel=' . urlencode($session->get('group_limit_sel')) .
            '&filter=' . urlencode($session->get('filter'))
        );
        
    } // undo

    public function redo()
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
                       'person_name' => $edit_info_data['data_new']['person_name'],
                       'person_lastname' => $edit_info_data['data_new']['person_lastname'],
                       'person_group' => $edit_info_data['data_new']['person_group'],
                       'person_leader' => $edit_info_data['data_new']['person_leader'],
                       'person_show' => $edit_info_data['data_new']['person_show']
                    );
                    $this->personModel->updatePerson($update_data, $edit_info_data['key']);
                    $info_message = 'Henkilön ' . $edit_info_data['data_new']['person_name'] . ' ' .  $edit_info_data['data_new']['person_lastname'] . ' tiedot palautettu.';
                    break;
                    
                case "add":
                    $insert_data = array(
                       'person_name' => $edit_info_data['data_new']['person_name'],
                       'person_lastname' => $edit_info_data['data_new']['person_lastname'],
                       'person_group' => $edit_info_data['data_new']['person_group'],
                       'person_leader' => $edit_info_data['data_new']['person_leader'],
                       'person_show' => $edit_info_data['data_new']['person_show']
                    );
                    $this->personModel->insertPerson($insert_data);
                    $info_message = 'Henkilö ' . $edit_info_data['data_new']['person_name'] . ' ' . $edit_info_data['data_new']['person_lastname'] . ' lisätty.';
                    break;
                    
                case "delete":
                    $person_id = $this->personModel->get_id_by_name($edit_info_data['data_old']['person_name'], $edit_info_data['data_old']['person_lastname']);
                    $this->personModel->deletePerson($person_id);
                    $info_message = 'Henkilön ' . $edit_info_data['data_old']['person_name'] . ' ' . $edit_info_data['data_old']['person_lastname'] . ' tiedot poistettu.';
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
            base_url('persons') .
            '?sort_by=' . urlencode($session->get('sort_by')) .
            '&sort_order=' . urlencode($session->get('sort_order')) .
            '&group_limit_sel=' . urlencode($session->get('group_limit_sel')) .
            '&filter=' . urlencode($session->get('filter'))
        );
    } // redo

}
