<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Models\TerritoryModel;

use App\Libraries\UndoRedoStack;

class EventController extends BaseController
{
    protected $eventModel;
    protected $territoryModel;
    protected $undoRedoStack;

 	public function initController(
		\CodeIgniter\HTTP\RequestInterface $request,
		\CodeIgniter\HTTP\ResponseInterface $response,
		\Psr\Log\LoggerInterface $logger
	) {
		parent::initController($request, $response, $logger);

   		helper('territory');

        $this->eventModel = new EventModel();
        $this->territoryModel = new TerritoryModel();
        $this->undoRedoStack = new UndoRedoStack();
    }

    public function display($code = 'A', $offset = 0) 
	{
		$session = session();
	    $limit = 5;
	    
	    $data['display_fields'] = array(
	        'alue_code'		=> 'numero',
	    );
	    
	    //State variables for event_view
	    $event_view_state_data = array(
	        'page_code'       => $code,
	        'page_offset'     => $offset
	    );
	    $session->set($event_view_state_data);
	    
	    //Poistetaan virheteksti näkyvistä
   		$session->remove('error');
	    
	    //Hae sivun tiedot
	    $page_data = $this->get_event_page($code, $offset, $limit,
	        $session->get('archiveYears'),
	        $session->get('eventOrder'));

	    foreach ($page_data as $key=>$value) {
	        $data[$key] = $page_data[$key];
	    }
	    $terr_count = $this->territoryModel->get_terr_group_count($code);
	    
	    //Hae sivun otsaikkorivi alasvetovalikkoa varten
	    $page_hdr = $this->get_event_page_headers($code, $offset, $limit);
	    //Array to string conversion
	    $code_sel = $page_hdr['code'] . $page_hdr['first'] . "-" . $page_hdr['last'];
	    $data['code_sel'] = $code_sel;
	    $data['offset'] = $offset;
	    
	    
	    //Number of cards
	    $data['num_headers'] = $terr_count;
	    
	    $data['sel_data'] = $this->get_terr_group_selector_data();
	   
	    //Muodostetaan sivutusvalikot sivun loppuun
        $data = $this->set_pagination_rows($data, $code, $limit);
        
        //Alusta tietorakenne undo/redo - toimintoa varten
        $undoRedoStack = new UndoRedoStack();
        $session->set('undoRedoStack', serialize($undoRedoStack));
        
        return view('event_view', $data);
    }

    private function get_event_page($code, $offset, $limit, $archive_time, $event_date_order)
    {
		$session = session(); 

        $page_data = array();
        
        $event_hdr_fields = array(
            'alue_code'   => 'alue_koodi',
            'alue_id'     => 'alue_id',
            'alue_group'  => 'ryhma'
        );
        
        $results = $this->eventModel->search_headers($event_hdr_fields, $code, $limit, $offset);
        
        $event_fields = array(
            'alue_code'        => 'alue_koodi',
            'event_type'       => 'event_tyyppi',
            'event_date'       => 'event_date',
            'person_name'      => 'etunimi',
            'person_lastname'  => 'sukunimi'
        );
        
        $event_hdrs = [];
        $events_data = [];
        
        foreach ($results['rows'] as $alue) {
       		$resultrow = new \stdClass();

            $resultrow->alue_code  = $alue->alue_code;
            $resultrow->alue_id    = $alue->alue_id;
            $resultrow->alue_group = $alue->alue_group;
            
            if ($alue->alue_group != 99) {
                // Hae alueen tapahtumat tunnuksella
                $event_results = $this->eventModel->search_event_data(
                    $event_fields,
                    $alue->alue_id,
                    $archive_time,
                    $event_date_order
                    );

                $events_alue = $this->eventModel->tabulate_alue_events(
                    $event_results,
                    $event_date_order
                    );
                
                $events_data[] = $events_alue;
            } else {
                // Luo "poistettu alue" -objekti
                $deleted = new \stdClass();
                $deleted->code     = $alue->alue_code;
                $deleted->returned = '';
                $deleted->name     = 'Alue poistettu';
                $deleted->taken    = '';
                
                // Asetetaan se taulukkomuotoon yhdenmukaisesti muiden kanssa
                $events_data[] = [$deleted];
            }
            
            $event_hdrs[] = $resultrow;
        }
        
        $page_data['event_headers'] = $event_hdrs;
        $page_data['event_data']    = $this->eventModel->tabulate($events_data);
        $page_data['page_cards']    = $results['num_rows'];
        
        return $page_data;
    }

    private function get_event_page_headers($code = 'A', $offset = 0, $limit = 5) 
    {
        $page_hdr_fields = array(
            'alue_code'		=> 'alue_koodi'
        );
        
        $results = $this->eventModel->search_headers($page_hdr_fields, $code, $limit, $offset);
        $page_hdrs = array();
        
        $last_column = $results['num_rows'] - 1;
        
        $page_hdrs['code'] = $code;
        $page_hdrs['offset'] = $offset;
        $page_hdrs['first'] =substr($results['rows'][0]->alue_code, 1);
        $page_hdrs['last'] = substr($results['rows'][$last_column]->alue_code, 1);
       
        return $page_hdrs;
    }

    private function get_terr_group_selector_data()
    {
        $limit = 5;
        $last = 5;
        $terrgroup_selection = array();
        
        //Hae aluekoodit
        $tresults = $this->eventModel->get_terr_codes();
        
        //Tee taulukko, jossa on avaimena aluekoodi ja sivun ensimmäinen ja viimeinen alue
        foreach ($tresults['rows'] as $territory_codes) {
            foreach ($territory_codes as $key=>$value) {
                $terr_count = $this->territoryModel->get_terr_group_count($value);
                
                for ($offset = 0; $offset < $terr_count; $offset = $offset + $limit) {
                    //Haetaan arvot kannasta
                    $page_hdrs = $this->get_event_page_headers($value, $offset, $limit);
                    
                    //Lisätään haettu alkio taulukkoon
                    $terrgroup_selection[] = $page_hdrs;
                    
                }
            }
        }
        return $terrgroup_selection;
    }

    private function set_pagination_rows($page_data, $code, $limit)
    {
        // Get territory codes
        $tresults = $this->eventModel->get_terr_codes();

        $t = "<div class='territorycodes'>";

        foreach ($tresults['rows'] as $aluekoodi) {
            foreach ($aluekoodi as $key => $value) {

                if ($value == $code) {
                    $t .= "<a class='active' href='" . site_url('eventView/'.$value.'/0') . "'>" . $value . "</a>";
                } else {
                    $t .= "<a href='" . site_url('eventView/'.$value.'/0') . "'>" . $value . "</a>";
                }
            }
        }

        $t .= "</div>";

        $page_data['terr_codes'] = $t;


        // Pagination
        $total_rows = $page_data['num_headers'];
        $total_pages = ceil($total_rows / $limit);

        $current_page = floor($page_data['offset'] / $limit) + 1;

        $pagination = "<div class='pagination'>";

        // First page
        if ($current_page > 1) {
            $pagination .= "<span class='firstlink'><a href='" . site_url('eventView/'.$code.'/0') . "'>&laquo;</a></span>";
        }

        // Previous page
        if ($current_page > 1) {
            $prev_offset = ($current_page - 2) * $limit;
            $pagination .= "<span class='prevlink'><a href='" . site_url('eventView/'.$code.'/'.$prev_offset) . "'>&lt;</a></span>";
        }

        // Page numbers
        for ($i = 1; $i <= $total_pages; $i++) {

            $offset = ($i - 1) * $limit;

            if ($i == $current_page) {
                $pagination .= "<span class='curlink'>" . $i . "</span>";
            } else {
                $pagination .= "<span class='numlink'><a href='" . site_url('eventView/'.$code.'/'.$offset) . "'>" . $i . "</a></span>";
            }
        }

        // Next page
        if ($current_page < $total_pages) {
            $next_offset = $current_page * $limit;
            $pagination .= "<span class='nextlink'><a href='" . site_url('eventView/'.$code.'/'.$next_offset) . "'>&gt;</a></span>";
        }

        // Last page
        if ($current_page < $total_pages) {
            $last_offset = ($total_pages - 1) * $limit;
            $pagination .= "<span class='lastlink'><a href='" . site_url('eventView/'.$code.'/'.$last_offset) . "'>&raquo;</a></span>";
        }

        $pagination .= "</div>";

        $page_data['links'] = $pagination;

        return $page_data;
    }
    
    public function display_bookkeeping()
    {
		$session = session();
        $code = 'A';
        $limit = 5;
        
        $data['display_fields'] = array(
            'alue_code'		=> 'numero',
        );
        
        //Hae alueryhmät ja ryhmien korttien lukumäärät
        $terr_groups = $this->get_terr_group_data();
        
        //Hae koko kirjanpito
        $event_data = array();
        
        foreach ($terr_groups as $code=>$count) {
            for ($offset = 0; $offset < $count; $offset = $offset + $limit) {
                $page_data = $this->get_event_page($code, $offset, $limit,
        	        $session->get('archiveYears'),
	                $session->get('eventOrder'));
                
                $event_data[] = $page_data;
            }
        }

        $data['bookkeeping'] = $event_data;
        
        return view('bookkeeping_view', $data);
    }
    
    private function get_terr_group_data()
    {
        $terrgroups = array();
        
        //Hae aluekoodit
        $tresults = $this->eventModel->get_terr_codes();
        
        //Tee taulukko, jossa on avaimena aluekoodi ja arvona korttien lkm
        foreach ($tresults['rows'] as $territory_codes) {
            foreach ($territory_codes as $key=>$value) {
                $terr_count = $this->territoryModel->get_terr_group_count($value);
  
                //Lisätään avain ja arvo taulukkoon
                $terrgroups[$value] = $terr_count;
            }
        }
        return $terrgroups;
    }
 
    public function event_delete_view($selectedYears = '3', $deletePersons = FALSE)
    {
        $data = $this->getCleanupSummaryData($selectedYears, $deletePersons);
        $data['deleted_event_count'] = null;
        
        return view('event_delete_dialog', $data);
    }

    private function getCleanupSummaryData($selectedYears, $deletePersons = false, $deleted_event_count = 0, $deleted_person_count = 0)
    {
        return [
            'archiveYearsOptions' => [
                '2'  => '2 vuotta',
                '3'  => '3 vuotta',
                '4'  => '4 vuotta',
                '5'  => '5 vuotta',
                '6'  => '6 vuotta',
                '7'  => '7 vuotta',
                '8'  => '8 vuotta',
                '9'  => '9 vuotta',
                '10' => '10 vuotta'
            ],
            'selectedYear'         => $selectedYears,
            'deletePersons'        => $deletePersons,
            'deleted_event_count'  => $deleted_event_count,
            'deleted_person_count' => $deleted_person_count
        ];
    }

    public function check_delete_options()
    {
		$session = session();
        $request = service('request');

        $selectedYears = $request->getPost('archive_years');
        $deletePersons = $request->getPost('delete_persons') ? 1 : 0;

        $action = $request->getPost('action');
        switch ($action) {
            case "Poista":
                $session->remove('error');
                $limit_date = $this->get_limit_date($selectedYears);

                // Avataan varmistusdialogi
                return $this->confirm_delete($selectedYears, $limit_date, $deletePersons);
                
            case "Paluu":
           		$session->remove('error');

                //Palataan päänäytölle
                return redirect_to_event_page();
                
            default:
                $msg = "Tunnistamaton toiminto";
                $session->setFlashdata('error', $msg);
                return $this->event_delete_view($selectedYears, $deletePersons);
            } // switch

    } // check_delete_options

    private function get_limit_date($selectedYears) {
        // Hae nykyinen vuosi ja kuukausi
        $currentYear = date('Y');
        $currentMonth = date('n');
        
        // Jos ollaan syyskuusta eteenpäin, otetaan yksi vuosi enemmän mukaan
        if ($currentMonth >= 9) {
            $year = $currentYear - $selectedYears + 1;
        } else {
            $year = $currentYear - $selectedYears;
        }
        
        $limit_date = (new \DateTime("$year-09-01"))->format('Y-m-d'); // Pvm muodossa "YYYY-MM-DD"
        
        return $limit_date;
    }

    public function confirm_delete($selectedYears, $limit_date, $deletePersons = FALSE)
    {
        $data['selectedYears'] = $selectedYears;
        $data['limit_date'] = $limit_date;
        $data['deletePersons'] = $deletePersons ? 1 : 0;

        return view('event_delete_confirm_dialog', $data);
    }

    public function event_delete_confirm_options($selectedYears, $limit_date, $deletePersons = FALSE)
    {
		$session = session();
        $request = service('request');

        $action = $request->getPost('action');
        switch ($action) {
            case "Kyllä":
                $session->remove('error');
                $delete_results = $this->delete_events_and_persons($limit_date, $deletePersons);
                
                if (is_string($delete_results)) {
                    return $delete_results;
                }

                $deleted_event_count = $delete_results['deleted_event_count'];
                $deleted_person_count = $delete_results['deleted_person_count'];
                
                // Kootaan data näkymälle
                $data = $this->getCleanupSummaryData($selectedYears, $deletePersons, $deleted_event_count, $deleted_person_count);
                
                // Näytetään näkymä uudelleen palautteella
                return view('event_delete_dialog', $data);
                
            case "Ei":
                $session->remove('error');
                //Palataan päänäytölle
                return redirect_to_event_page();
                
            default:
                $msg = "Tunnistamaton toiminto";
                $session->setFlashdata('error', $msg);
                return $this->event_delete_view($selectedYears, $deletePersons);
        } // switch
        
    } // event_delete_confirm_options

    private function delete_events_and_persons($limit_date, $deletePersons)
    {
        $deleted_event_count = $this->eventModel->delete_events($limit_date);

        if ($deleted_event_count === null) {
            $result_data['error_title'] = 'Virhe tietojen poistossa';
            $result_data['error_message'] = 'Valitse alla olevasta painikkeesta palataksesi pääsivulle.';
            $result_data['base_url'] = 'eventView';

            return view('common/territory_error_view', $result_data);
        }

        $deleted_person_count = 0;

        if ($deletePersons) {
            $deleted_person_count = $this->eventModel->delete_persons_having_no_events();

            if ($deleted_person_count === null) {
                // Henkilöiden poisto epäonnistui.
                // Tapahtumat on kuitenkin jo poistettu.
                $result_data['error_title'] = 'Virhe henkilöiden poistossa';
                $result_data['error_message'] = 'Tapahtumat poistettiin, mutta henkilöiden poistossa tapahtui virhe.';
                $result_data['base_url'] = 'eventView';

                return view('common/territory_error_view', $result_data);
            }
        }

        $result_data['deleted_event_count'] = $deleted_event_count;
        $result_data['deleted_person_count'] = $deleted_person_count;

        return $result_data;
    }
  
}
