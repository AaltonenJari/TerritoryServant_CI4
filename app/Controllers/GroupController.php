<?php

namespace App\Controllers;

use App\Models\GroupModel;

use App\Libraries\UndoRedoStack;

class GroupController extends BaseController
{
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

        $this->groupModel = new GroupModel();

        $this->undoRedoStack = new UndoRedoStack();
        $this->stackKey = 'undo_redo_terr_edit';
    }

    public function display(
        $sort_by = 'group_id', 
        $sort_order = 'asc', 
        $filter = '') 
    {
   		$request = $this->request;
		$session = session();

		$sort_by = $request->getGet('sort_by') ?? $sort_by;
        $sort_order = $request->getGet('sort_order') ?? $sort_order;
        $filter = $request->getGet('filter') ?? $filter;

        //State variables for group_view
        if (($sort_by != $session->get('sort_by')) ||
            ($sort_order != $session->get('sort_order')) ||
            ($filter != $session->get('filter'))) 
            {
                //Jos jokin tilamuuttuja muuttuu, poistetaan virheteksti näkyvistä
                $session->remove('error');
            }
            
        //Tallenna näytön uusi tila
        $group_view_state_data = array(
            'sort_by'         => $sort_by,
            'sort_order'      => $sort_order,
            'filter'          => $filter
        );
        $session->set($group_view_state_data);
        
        //Hakuparametrit näytölle
        $data['display_fields'] = array(
            'group_id'		=> 'tunnus',
            'group_name'	=> 'nimi',
            'group_events' 	=> 'tapahtumia',
            'person_count'	=> 'poisto'
        );
        
        //Hakuparametrit kantaan
        $data['database_fields'] = array(
            'group_id'		=> 'tunnus',
            'group_name'	=> 'nimi',
            'group_events'	=> 'tapahtumia',
            'person_count'	=> 'määrä'
        );

        
        //Hae tiedot
        $results = $this->groupModel->search($data['database_fields'], $sort_by, $sort_order);

        //Tiedot näytölle sooiviksi
        $data['groups'] = $results['rows'];
        
        $data['num_results'] = $results ? (int) $results['num_rows'] : 0;
        
        //Parameters back to view page
        $data['sort_by'] = $sort_by;
        $data['sort_order'] = $sort_order;
        $data['filter'] = $filter;
                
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
                
        return view('group_view', $data);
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
                $msg = "Tunnistamaton toiminto.";
                $num_vars = count( explode( '###', http_build_query($_POST, '', '###') ) );
                $max_num_vars = ini_get('max_input_vars');
                if ($num_vars > $max_num_vars) {
                    $msg .= " Input-parametreja on enemmän kuin " . $max_num_vars;
                }
                $session->setFlashdata('error', $msg);

                //Palataan päänäytölle siinä tilassa, kuin se oli ennen päivitystä
                return redirect()->to(
                    base_url('groups') .
                    '?sort_by=' . urlencode($session->get('sort_by')) .
                    '&sort_order=' . urlencode($session->get('sort_order')) .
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
        $field_group_names = $request->getPost('group_name');
        $field_group_events = $request->getPost('group_events');

        // Vanhat arvot
        $field_group_ids = $request->getPost('group_id_old');
        $field_old_group_names = $request->getPost('group_name_old');
        $field_old_group_events = $request->getPost('group_events_old');
        
        // Undo/redo-pino
        $this->loadUndoRedoStack($this->stackKey);
        
        $updated_rows = 0;
        foreach ($field_group_ids as $i => $group_id) {

            // Tarkistetaan, onko rivin tietoja muutettu.
            if (($field_group_names[$i] != $field_old_group_names[$i]) ||
                ($field_group_events[$i] != $field_old_group_events[$i])) {
                    
                    $update_data = array(
                        'group_name'		=> $field_group_names[$i],
                        'group_events'	    => $field_group_events[$i]
                    );
                    $this->groupModel->updateGroup($update_data, $group_id);
                     
                    //Tiedot undo/redo -toimintoa varten
                    $update_data_old = array(
                        'group_name'		=> $field_old_group_names[$i],
                        'group_events'	    => $field_old_group_events[$i]
                    );
                    
                    $edit_info = array(
                        'operation'	=> 'edit',
                        'key'		=> $group_id,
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
        
        //Palataan päänäytölle siinä tilassa, kuin se oli ennen päivitystä
        return redirect()->to(
            base_url('groups') . '?' . http_build_query([
                'sort_by' => $session->get('sort_by'),
                'sort_order' => $session->get('sort_order'),
                'filter' => $session->get('filter') ?? ''
            ])
        );    

    } // update_rows

    private function undo() 
    {
        $session = session();
        
        // Undo/redo-pino
        $this->loadUndoRedoStack($this->stackKey);
        
        if ($this->undoRedoStack->can_undo()) {
            $edit_info_data = $this->undoRedoStack->undo();
            
            $group_id = $edit_info_data['key'];
            switch ($edit_info_data['operation']) {
                case "edit":
                    //Peru muutos
                    $update_data = array(
                      'group_name' => $edit_info_data['data_old']['group_name'],
                      'group_events' => $edit_info_data['data_old']['group_events']
                    );
                    $this->groupModel->updateGroup($update_data, $edit_info_data['key']);
                    $info_message = 'Ryhmän ' . $group_id . ' ' . $edit_info_data['data_old']['group_name'] . ' muutos peruttu.';
                    break;
                    
                case "add":
                    //Poista lisätty rivi
                    $this->groupModel->deleteGroup($group_id);
                    $info_message = 'Ryhmän ' . $group_id . ' ' . $edit_info_data['data_new']['group_name'] . ' lisäys peruttu.';
                    break;
                    
                case "delete":
                    //Lisää poistettu rivi
                    $insert_data = array(
                      'group_name' => $edit_info_data['data_old']['group_name'],
                      'group_events' => $edit_info_data['data_old']['group_events']
                    );
                    $this->groupModel->insertGroup($insert_data);
                    $info_message = 'Ryhmän ' . $group_id . ' ' . $edit_info_data['data_old']['group_name'] . ' tiedot palautettu.';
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
            base_url('groups') .
            '?sort_by=' . urlencode($session->get('sort_by')) .
            '&sort_order=' . urlencode($session->get('sort_order')) .
            '&filter=' . urlencode($session->get('filter'))
        );
    }

    public function redo()
    {
        $session = session();
        
        // Undo/redo-pino
        $this->loadUndoRedoStack($this->stackKey);
        
        if ($this->undoRedoStack->can_redo()) {
            $edit_info_data = $this->undoRedoStack->redo();

            $group_id = $edit_info_data['key'];
            
            switch ($edit_info_data['operation']) {
                case "edit":
                    //Palauta muutos
                    $update_data = array(
                       'group_name' => $edit_info_data['data_new']['group_name'],
                       'group_events' => $edit_info_data['data_new']['group_events']
                    );
                    $this->groupModel->updateGroup($update_data, $edit_info_data['key']);
                    $info_message = 'Ryhmän ' . $group_id . ' ' . $edit_info_data['data_new']['group_name'] . ' tiedot palautettu.';
                    break;
                    
                case "add":
                    $insert_data = array(
                       'group_name' => $edit_info_data['data_new']['group_name'],
                       'group_events' => $edit_info_data['data_new']['group_events']
                    );
                    $this->groupModel->insertGroup($insert_data);
                    $info_message = 'Ryhmän ' . $group_id . ' ' . $edit_info_data['data_new']['group_name'] . ' lisätty.';
                    break;
                    
                case "delete":
                    $this->groupModel->deleteGroup($group_id);
                    $info_message = 'Ryhmän ' . $group_id . ' ' . $edit_info_data['data_old']['group_name'] . ' tiedot poistettu.';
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
            base_url('groups') .
            '?sort_by=' . urlencode($session->get('sort_by')) .
            '&sort_order=' . urlencode($session->get('sort_order')) .
            '&filter=' . urlencode($session->get('filter'))
        );
    }

}