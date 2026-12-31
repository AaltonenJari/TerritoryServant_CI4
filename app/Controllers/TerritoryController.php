<?php

namespace App\Controllers;

use App\Models\TerritoryModel;
use App\Models\EventModel;
use App\Models\PersonModel;
use App\Models\SettingsModel;

class TerritoryController extends BaseController
{
    protected $territoryModel;
	protected $eventModel;
	protected $personModel;
	protected $settingsModel;
	
	public function initController(
		\CodeIgniter\HTTP\RequestInterface $request,
		\CodeIgniter\HTTP\ResponseInterface $response,
		\Psr\Log\LoggerInterface $logger
	) {
		parent::initController($request, $response, $logger);

		helper('territory');

		$this->territoryModel = new TerritoryModel();
		$this->eventModel = new EventModel();
		$this->personModel = new PersonModel();
		$this->settingsModel = new SettingsModel();
	}


	public function index()
	{
		if ($this->settingsModel->tableExists('settings')) {
			session()->remove('initialized');
		}

		$this->settingsModel->checkInitializeSettings();

		return $this->display_frontpage();
	}
	
	public function display_frontpage()
	{
		$session = session();

		// Jos asetuksia ei ole alustettu, haetaan asetukset.
		if (empty($session->get('initialized'))) {
			// Lisätään SettingsModel-kutsu.
			$this->settingsModel->checkInitializeSettings();
		}
        $session->set('maintenance_initialized', false); // Reset maintenance view state when leaving the maintenance page

		// Käyntitavan ylikirjoitusta ei käytetä oletuksena.
		$session->set('override_visit_method', false);

        // Aseta etusivun näyttöparametrit
		$sort_by = 'event_last_date_returned';
		$sort_order = 'asc';
		$chkbox_sel = '1'; // Aluepöydässä
		$date_sel = '2';   // Yli 4 kk käymättä
		$code_sel = '0';   // Kaikki
		$bt_switch = '0';
		$filter = '';

		// State variables for territory_view		
		$territory_view_state = [
			'sort_by'       => $sort_by,
			'sort_order'    => $sort_order,
			'chkbox_sel'    => $chkbox_sel,
			'date_sel'      => $date_sel,
			'code_sel'      => $code_sel,
			'filter'        => $filter,
			'sivutunnus'    => '1',
			'limit_date_sw' => '0'
		];
		$session->set($territory_view_state);

		// Poistetaan virheteksti näkyvistä.
		$session->remove('error');

		// Varsinainen näyttölogiikka lisätään myöhemmin.
		return $this->display_control(
			$sort_by,
			$sort_order,
			$chkbox_sel,
			$date_sel,
			$code_sel,
			$bt_switch,
			$filter
		);
	}
	
	/* Päätoiminnallisuus */
	public function display(
		$sort_by = 'alue_code',
		$sort_order = 'asc',
		$chkbox_sel = '0',
		$date_sel = '0',
		$code_sel = '0',
		$filter = ''
	) {
		$request = $this->request;
		$session = session();

		// Query-parametrit tai aiemmin tallennetut session arvot.
		$restore = $request->getGet('restore') === '1';

		if ($restore) {
			// Palautetaan historian avaamista edeltävä näkymä.
			$sort_by = $session->get('sort_by');
			$sort_order = $session->get('sort_order');
			$chkbox_sel = $session->get('chkbox_sel');
			$date_sel = $session->get('date_sel');
			$code_sel = $session->get('code_sel');
			$filter = $session->get('filter') ?? '';
		} else {
			// Normaali kutsu: URL-parametrit tai oletusarvot.
			$sort_by = $request->getGet('sort_by') ?? $sort_by;
			$sort_order = $request->getGet('sort_order') ?? $sort_order;
			$code_sel = $request->getGet('code') ?? $code_sel;
			$chkbox_sel = $request->getGet('chk') ?? $chkbox_sel;
			$date_sel = $request->getGet('date') ?? $date_sel;
			$filter = $request->getGet('filter') ?? $filter;
		}

		$filter = urldecode($filter);

		// Jos parametreja ei ole annettu, älä käytä kv-viikon alkupäivää rajauksessa.
		if ($request->getGet('sort_by') === null) {

			// Poista myös kierrosviikon alusta -asetus.
			$limit_date_sw = '0';

			$session->set('limit_date_sw', $limit_date_sw);

			// Poistetaan virheteksti näkyvistä.
			$session->remove('error');

			// Älä ylikirjoita käyntitapaa.
			$session->set('override_visit_method', false);
		}

		// Näytetäänkö liikealueet?
		$bt_switch = $session->get('btSwitch');

		$limit_date_sw = $session->get('limit_date_sw');

		// Tallennetaan näkymän tilatiedot.
		$territory_view_state = [
			'sort_by'       => $sort_by,
			'sort_order'    => $sort_order,
			'chkbox_sel'    => $chkbox_sel,
			'date_sel'      => $date_sel,
			'code_sel'      => $code_sel,
			'filter'        => $filter,
			'sivutunnus'    => '2',
			'limit_date_sw' => $limit_date_sw
		];

		$session->set($territory_view_state);

		// Yhteinen näyttökäsittely.
		return $this->display_control(
			$sort_by,
			$sort_order,
			$chkbox_sel,
			$date_sel,
			$code_sel,
			$bt_switch,
			$filter
		);
	}

	public function display_control(
		$sort_by = 'alue_code',
		$sort_order = 'asc',
		$chkbox_sel = '0',
		$date_sel = '0',
		$code_sel = '0',
		$bt_switch = '0',
		$filter = ''
	) {
		$session = session();

		// Hakuparametrit näytölle.
		$data['display_fields'] = $this->get_display_fields();

		// Hakuparametrit kantaan.
		$data['database_fields'] = $this->get_database_fields();

		// Korjaa ääkköset takaisin.
		$filter = urldecode($filter);

		// Käytetäänkö rajauspäivämääränä kuluvaa päivää
		// vai kierrosviikon alkupäivää?
		$limit_date_sw = $session->get('limit_date_sw');

		// Piilotetaanko alueen luukutustapahtumat?
		$ignore_visit_method = $session->get('override_visit_method');

		if ($ignore_visit_method) {
			$hide_visit_method_sw = false;
		} else {
			$hide_visit_method_sw = $session->get('hideVisitMethodSwitch');
		}

		// Hae tiedot.
		$result = $this->territoryModel->search(
			$data['database_fields'],
			$sort_by,
			$sort_order,
			$chkbox_sel,
			$date_sel,
			$code_sel,
			$bt_switch,
			$limit_date_sw,
			$hide_visit_method_sw
		);

		// Tiedot näytölle sopiviksi.
		$data_alueet = $this->create_terr_displayrows($result);

		$data['num_results'] = $result ? (int) $result['num_rows'] : 0;

		// Hae tiedot toisella luukutustapahtumatiedolla.
		// Älä rajaa päivämäärällä.
		$results_alt = $this->territoryModel->search(
			$data['database_fields'],
			$sort_by,
			$sort_order,
			$chkbox_sel,
			'0',
			$code_sel,
			$bt_switch,
			$limit_date_sw,
			!$hide_visit_method_sw
		);

		$data_alueet_alt = $this->create_alternative_table($results_alt);

		// Yhdistä haetut tiedot.
		$data['alueet'] = $this->addAltAreaData(
			$data_alueet,
			$data_alueet_alt
		);

		$data['pagination'] = '';

		// Parametrit takaisin näkymälle.
		$data['sort_by'] = $sort_by;
		$data['sort_order'] = $sort_order;
		$data['chkbox_sel'] = $chkbox_sel;
		$data['date_sel'] = $date_sel;
		$data['code_sel'] = $code_sel;
		$data['filter'] = $session->get('filter');

		// Hae aluekoodit.
		$tresults = $this->eventModel->get_terr_codes();

		$data['territory_codes'] = $tresults['rows'];

		return view('territory_view', $data);
	}
	
	private function get_display_fields()
	{
		return [
			'alue_code'               => 'numero',
			'alue_detail'             => 'alue_nimi',
			'alue_location'           => 'lisätieto',
			'lainassa'                => 'lainassa',
			'event_visit_method'      => 'luukutettu',
			'event_last_date_returned' => 'käyty',
			'event_last_date_lent'    => 'lainattu',
			'name'                    => 'kenellä'
		];
	}
	
	private function get_database_fields()
	{
		/* Taulukon avaimet ovat varsinaisia SQL-sarakenimiä ja arvot näyttöä varten käytettäviä otsikoita. */
		return [
			'alue_id' => 'alue_id',
			'alue_code' => 'alue_koodi',
			'alue_detail' => 'alue_nimi',
			'alue_location' => 'alue_tietoja',
			'lainassa' => 'alue_lainassa',
			'alue_lastdate' => 'merkitty',
			'e2.visit_method AS event_visit_method' => 'luukutettu',
			'e2.event_date AS event_last_date_returned' => 'palautettu',
			'e.event_date AS event_last_date_lent' => 'lainattu',
			'person_name' => 'etunimi',
			'person_lastname' => 'sukunimi'
		];
	}
	
	private function create_terr_displayrows($results)
	{
		$r = [];

		foreach ($results['rows'] as $aluerivi) {
			$r[] = $this->get_teritory_row($aluerivi);
		}

		return $r;
	}


	private function get_teritory_row($aluerivi)
	{
		$session = session();

		$row = new \stdClass();

		// Suorat kentät
		$row->alue_id       = isset($aluerivi->alue_id) ? $aluerivi->alue_id : "";
		$row->alue_code     = isset($aluerivi->alue_code) ? $aluerivi->alue_code : "";
		$row->alue_detail   = isset($aluerivi->alue_detail) ? $aluerivi->alue_detail : "";
		$row->alue_location = isset($aluerivi->alue_location) ? $aluerivi->alue_location : "";
		$row->lainassa      = isset($aluerivi->lainassa) ? $aluerivi->lainassa : "0";
		$row->event_visit_method = isset($aluerivi->event_visit_method) ? $aluerivi->event_visit_method : "0";

		// Nimi
		$row->name = "";

		if ($row->lainassa == "1") {
			$first = isset($aluerivi->person_name) ? $aluerivi->person_name : "";
			$last = isset($aluerivi->person_lastname) ? $aluerivi->person_lastname : "";

			if (!empty($first) || !empty($last)) {
				if ($session->get('namePresentation') == "0") {
					$row->name = trim($first . " " . $last);
				} else {
					if (!empty($first) && !empty($last)) {
						$row->name = $last . ", " . $first;
					} else {
						$row->name = $last ?: $first;
					}
				}
			}
		}

		// Lainapäivä
		if ($row->lainassa == "1" && !empty($aluerivi->event_last_date_lent)) {
			$row->event_last_date_lent =
				(new \DateTime($aluerivi->event_last_date_lent))->format('j.n.Y');
		} else {
			$row->event_last_date_lent = "";
		}

		// Palautuspäivä
		if (!empty($aluerivi->event_last_date_returned)) {
			$row->event_last_date_returned =
				(new \DateTime($aluerivi->event_last_date_returned))->format('j.n.Y');
		} else {
			// Määritä palautuspäivä, jos sitä ei ole asetettu.
			$event_count = $this->territoryModel->get_territory_event_count($row->alue_id);

			if ($event_count > 0) {
				// Tarkasta, onko viimeisin tapahtuma luukutus.
				$event_save_switch = $session->get('eventSaveSwitch');

				// Hae alueen viimeisin tapahtuma.
				$columns_event = [
					'event_id',
					'visit_method'
				];

				$event_results = $this->eventModel->get_latest_event_data(
					$columns_event,
					$row->alue_id,
					$event_save_switch
				);

				$event_result_row = $event_results['rows'][0];

				if ($event_result_row->visit_method) {
					// Jos on luukutus, käytä oletuspäivää.
					$row->event_last_date_returned =
						formatDate(get_default_return_date());
				} else {
					// Muuten käytä alue_lastdatea.
					$row->event_last_date_returned =
						formatDate($aluerivi->alue_lastdate);
				}
			} else {
				// Jos alueella ei ole tapahtumia, käytä alueen viimeisintä käyntipäivää.
				$row->event_last_date_returned =
					formatDate($aluerivi->alue_lastdate);
			}
		}

		return $row;
	}
	
	private function create_alternative_table($results)
	{
		$filtered_results = [];

		foreach ($results['rows'] as $row) {
			$last_date_returned = formatDate($row->event_last_date_returned);
			$visit_method = $row->event_visit_method;

			// Jos alueella ei ole tapahtumia, käytä alueen viimeisintä käyntipäivää.
			if ($visit_method == null && $row->lainassa == 0) {
				$last_date_returned = formatDate($row->alue_lastdate);
				$visit_method = 0;
			}

			$filtered_results[] = [
				'alue_id' => $row->alue_id,
				'alue_code' => $row->alue_code,
				'event_visit_method' => $visit_method,
				'event_last_date_returned' => $last_date_returned
			];
		}

		return $filtered_results;
	}

	private function addAltAreaData($data_alueet, $data_alueet_alt)
	{
		// Muodostetaan hakemisto alt-taulukosta alue_id:n perusteella.
		$alt_index = [];

		foreach ($data_alueet_alt as $row) {
			$alt_index[$row['alue_id']] = $row;
		}

		// Lisätään alt-taulukon tiedot alkuperäisiin olioihin.
		foreach ($data_alueet as $row) {
			$alue_id = $row->alue_id;

			if (isset($alt_index[$alue_id])) {
				$row->alt_event_visit_method =
					$alt_index[$alue_id]['event_visit_method'];

				$row->alt_event_last_date_returned =
					$alt_index[$alue_id]['event_last_date_returned'];
			} else {
				$row->alt_event_visit_method = 0;
				$row->alt_event_last_date_returned = '1.1.2000';
			}
		}

		return $data_alueet;
	}

   /* Funktioita seurantaan */
   /* Merkintä- ja palautuskehotusten muodostaminen */
   /* Näyttää ja listaa alueet, jotka ovat olleet lainassa vähintään 4 kk ajan */
   public function display_mark_exhort() 
    {
		$session = session();       
		// Ylikirjaa käyntitavan määritys
		$session->set('override_visit_method', true);
        
        // Aseta näyttöparametrit
        $sort_by = 'name';
        $sort_order = 'asc';
        $chkbox_sel = '2';
        $date_sel = '5'; //Merkitty viimeksi 4 kk sitten
        $code_sel = '0';
        $bt_switch = '0';
        $filter = '';
        
        // State variables for territory_view
        $territory_view_state_data = array(
            'sort_by'         => $sort_by,
            'sort_order'      => $sort_order,
            'chkbox_sel'      => $chkbox_sel,
            'date_sel'        => $date_sel,
            'code_sel'        => $code_sel,
            'filter'          => $filter,
            'sivutunnus'      => "2"
        );
        $session->set($territory_view_state_data);
        
        //Hakuparametrit kantaan
        $data['database_fields'] = $this->get_database_fields();
        
		// Käytetäänkö rajauspäivämääränä kuluvaa päivää
		// vai kierrosviikon alkupäivää?
		$limit_date_sw = $session->get('limit_date_sw');

		$data['report_date'] = $this->getReportDate($limit_date_sw);
        
        //Hae tiedot
        $results = $this->territoryModel->search(
			$data['database_fields'], 
			$sort_by, 
			$sort_order, 
			$chkbox_sel, 
			$date_sel, 
			$code_sel, 
			$bt_switch, 
			$limit_date_sw
		);
        
		// Tiedot näytölle sopiviksi.
        $data['terr_mark_list'] = $this->create_terr_mark_rows($results);
        $data['num_results'] = $results['num_rows'];

        $data['exhort'] = "MARK";
        
		return view('territory_mark_view', $data);
    }
    
	/* Näyttää ja listaa alueet, jotka ovat olleet lainassa vähintään vuoden aikana */
	public function display_return_exhort()
    {
		$session = session();       
		// Ylikirjaa käyntitavan määritys
		$session->set('override_visit_method', true);
        
        //Aseta näyttöparametrit
        $sort_by = 'name';
        $sort_order = 'asc';
        $chkbox_sel = '2';
        $date_sel = '4';
        $code_sel = '0';
        $bt_switch = '0';
        $filter = '';
        
        // State variables for territory_view
        $territory_view_state_data = array(
            'sort_by'         => $sort_by,
            'sort_order'      => $sort_order,
            'chkbox_sel'      => $chkbox_sel,
            'date_sel'        => $date_sel,
            'code_sel'        => $code_sel,
            'filter'          => $filter,
            'sivutunnus'      => "2"
        );
        $session->set($territory_view_state_data);
        
        //Hakuparametrit kantaan
        $data['database_fields'] = $this->get_database_fields();
        
		// Käytetäänkö rajauspäivämääränä kuluvaa päivää
		// vai kierrosviikon alkupäivää?
        $limit_date_sw = $session->get('limit_date_sw');

		$data['report_date'] = $this->getReportDate($limit_date_sw);
        
        //Hae tiedot
        $results = $this->territoryModel->search(
			$data['database_fields'], 
			$sort_by, 
			$sort_order, 
			$chkbox_sel, 
			$date_sel,
			$code_sel,
			$bt_switch,
			$limit_date_sw
		);
        
		// Tiedot näytölle sopiviksi.
        $data['terr_mark_list'] = $this->create_lent_rows($results);

        //Laske löytyneiden alueiden lkm
        $terr_count = 0;
        foreach ($data['terr_mark_list'] as $lender) {
            $terr_count = $terr_count + count($lender['territories']);
        }
        $data['num_results'] = $terr_count;
        $data['exhort'] = "RETURN";
        
        return view('territory_mark_view', $data);
    }

    private function getReportDate($limit_date_sw) 
	{
   		$session = session();       
    
        //Jos Kierrosviikon alusta -täppä on päällä,
        if (!empty($limit_date_sw)) {
            // käytä kv-viikon alkupäivää
			$startDate = $session->get('circuitWeekStart');
            $unixDate = strtotime($startDate);
            $report_date = date('j.n.Y', $unixDate);
        } else {
            // käytä kuluvaa päivää
            $today = date("Y-m-d");
            $unixDate = strtotime($today);
            $report_date = date('j.n.Y', $unixDate);
        }
        return $report_date;
    }

	private function create_lent_rows($results)
    {
  		$session = session();       
    
        // 1. määritä rajapäivä
        if ($session->get('limit_date_sw') == '0') {
            $limitDate = new \DateTime(); // today
        } else {
            $limitDate = new \DateTime($session->get('circuitWeekStart'));
        }
        $limitDate->modify('-1 year');
        
        // 2. suodata rivit
        $filtered = [];
        
        foreach ($results['rows'] as $terr_row) {
            
            if (empty($terr_row->event_last_date_lent)) {
                continue;
            }
            
            $lending_date = new \DateTime($terr_row->event_last_date_lent);
            
            if ($lending_date < $limitDate) {
                $filtered[] = $terr_row;
            }
        }
        
        // 3. käytä olemassa olevaa ryhmittelyä
        return $this->create_terr_mark_rows([
            'rows' => $filtered
        ]);
    }

   private function create_terr_mark_rows($results)
    {
        $terr_result = [];
        $territories = [];
        $prev_name = null;
        
        foreach ($results['rows'] as $terr_row) {
            
            $row = $this->get_teritory_exhort_row($terr_row);
            $name = isset($row->name) ? $row->name : "";
            
            // jos nimi vaihtuu
            if ($prev_name !== null && $name !== $prev_name) {
                $terr_result[] = [
                    'name' => $prev_name,
                    'territories' => $territories
                ];
                $territories = [];
            }
            
            $territories[] = $row;
            $prev_name = $name;
        }
        
        // viimeinen ryhmä
        if ($prev_name !== null) {
            $terr_result[] = [
                'name' => $prev_name,
                'territories' => $territories
            ];
        }
        
        return $terr_result;
    }

	  private function get_teritory_exhort_row($aluerivi) {
 		$session = session();       
        $resultrow = new \stdClass();

        // numero
        $resultrow->alue_number = $aluerivi->alue_code;
        
        // nimi (detail + location)
        if (empty($aluerivi->alue_detail)) {
            $resultrow->alue_name = $aluerivi->alue_location;
        } else {
            $resultrow->alue_name = $aluerivi->alue_detail . ", " . $aluerivi->alue_location;
        }
        
        // Lainapäivä
        if (!empty($aluerivi->event_last_date_lent)) {
            $d = new \DateTime($aluerivi->event_last_date_lent);
            $resultrow->event_last_date_lent = $d->format('j.n.Y');
        } else {
            $resultrow->event_last_date_lent = "";
        }
        
        // alueen käyntipäivä
        if (!empty($aluerivi->alue_lastdate)) {
            $d = new \DateTime($aluerivi->alue_lastdate);
            $resultrow->alue_lastdate = $d->format('j.n.Y');
        } else {
            $resultrow->alue_lastdate = "";
        }
        
        // nimi (julistaja)
        if ($aluerivi->lainassa == "1") {
            if ($session->get('namePresentation') == "0") {
                $resultrow->name = $aluerivi->person_name . ' ' . $aluerivi->person_lastname;
            } else {
                $resultrow->name = $aluerivi->person_lastname . ', ' . $aluerivi->person_name;
            }
        } else {
            $resultrow->name = "";
        }
        
        return $resultrow;
    }

	/* Muodostaa ja näyttää kierrosvalvojan raportin */
    public function circuit_report()
    {
		$session = session(); 

        //Ylikirjaa käyntitavan määritys
        $session->set('override_visit_method', true);
 
		/* Kierrosviikon alku- ja loppupäivämäärät */
        $data['circuit_week_start'] = $session->get('circuitWeekStart');
        $data['circuit_week_end'] = $session->get('circuitWeekEnd');
        
		// Käytetäänkö rajauspäivämääränä kuluvaa päivää
		// vai kierrosviikon alkupäivää?
         $limit_date_sw = $session->get('limit_date_sw');

        //Jos Kierrosviikon alusta -täppä on päällä, käytä kv-viikon alkupäivää
        if (!empty($limit_date_sw)) {
            $data['is_cw_coming'] = true;
            $date_sw = '1';
        } else {
            // muuten kuluva päivää
            $data['is_cw_coming'] = false;
            $date_sw = '0';
        }
        
        $data['report_date'] = $this->getReportDate($limit_date_sw);
        
        //Total count query
        $territory_total = $this->territoryModel->getTerritoryCount('0', '0', '0', '1', $date_sw);
        $data['territory_total_count'] = $territory_total;
 
        //Hae tiedot alueita lainanneista seurakunnista
        $results = $this->territoryModel->get_borrowing_congs();
        $data['lainaukset'] = $results['rows'];
        $borrowed_total = count($results['rows']);
         
        $liikealue_lkm = $this->territoryModel->get_terr_group_count('L');
        $data['liikealue_count'] = $liikealue_lkm;
        
        $actual_total = $territory_total - $borrowed_total - $liikealue_lkm;
        $data['actual_total'] = $actual_total;
        
        //Vuosi käymättä lkm
        $year_uncovered_total = $this->territoryModel->getTerritoryCount('0', '1', '0', '0', $date_sw);
        $data['vuosi_kaikki'] = $year_uncovered_total;
        $data['vuosi_lainassa'] = $this->territoryModel->getTerritoryCount('2', '1', '0', '0', $date_sw);
        $data['vuosi_laatikossa'] = $this->territoryModel->getTerritoryCount('1', '1', '0', '0', $date_sw);
        
        $covered_total = $actual_total - $year_uncovered_total;
        $data['covered_total'] = $covered_total;
        $covered_percent = $covered_total / $actual_total * 100;
        $covered_percent = round($covered_percent); //Pyöristys
        $data['covered_percent'] = $covered_percent;
        
        $sort_by = 'name';
        $sort_order = 'asc';
        $chkbox_sel = '0'; //Kaikki alueet
        $date_sel = '6'; //yli 12 kk käymättä
        $code_sel = '0'; //Kaikki

		// State variables for territory_view
        $territory_view_state_data = array(
            'sort_by'         => $sort_by,
            'sort_order'      => $sort_order,
            'chkbox_sel'      => $chkbox_sel,
            'date_sel'        => $date_sel,
            'code_sel'        => $code_sel
        );
        $session->set('territory_view_state', $territory_view_state_data);

        // Näytetään raportti uudelleen, jos kv-täppä vaihtuu
       	$session->set('date_sel', 6);
        
		return view('circuit_report_view', $data);
    }

	/* Näyttää tilastotiedot alueista */
    public function display_statistics() {
		$session = session(); 

        //Hae tilastotiedot
        $data = $this->get_statistic_data();
        
        // Näytetään tilastonäyttö uudelleen, jos kv-täppä vaihtuu
       	$session->set('date_sel', 7);
        
        // näytä tiedot
		return view('statistics_view', $data);
    }

    private function get_statistic_data() {
		$session = session(); 

		// Käytetäänkö rajauspäivämääränä kuluvaa päivää
		// vai kierrosviikon alkupäivää?
         $limit_date_sw = $session->get('limit_date_sw');
        
        //Jos Kierrosviikon alusta -täppä on päällä, käytä kv-viikon alkupäivää
        if (!empty($limit_date_sw)) {
            $data['is_cw_coming'] = true;
            $date_sw = '1';
        } else {
            // muuten kuluva päivää
            $data['is_cw_coming'] = false;
            $date_sw = '0';
        }
        
        $data['report_date'] = $this->getReportDate($limit_date_sw);
        
        
        //Näytetäänkö myäs liikeakueet?
        $bt_switch = $session->get('btSwitch');
        
        $statistic_results = array();
        
        //Hae aluekoodit
        $territoryCodes = $this->eventModel->get_terr_codes();
        foreach ($territoryCodes['rows'] as $alueKoodi) {
            $group_code = $alueKoodi->letter;
            
            if (($bt_switch == '0') && ($group_code == 'L')) {
                continue;
            }
            
            $terr_code = $group_code . '1'; //Ryhmän 1. alue
            $group_name = $this->territoryModel->get_terr_aditional_info($terr_code);
            
            if ($group_name == '-1') {
                // Jos ei löydy, kokeillaan neljättä riviä
                $terr_code = $group_code . '4'; //Ryhmän 4. alue
                $group_name = $this->territoryModel->get_terr_aditional_info($terr_code);
            }
            
            //Alueryhmän alueiden kokonaismäärä
            $group_total = $this->territoryModel->getTerritoryCount('0', '0', $group_code, $bt_switch, $date_sw);
            
            //Alueryhmän alueista vuosi käymättä
            $group_uncovered = $this->territoryModel->getTerritoryCount('0', '4', $group_code, $bt_switch, $date_sw);
            
            $statistic_results[] = array(
                'code' => $group_code,
                'name' => $group_name,
                'uncovered' => $group_uncovered,
                'uncovered_pc' => (int)($group_uncovered / $group_total * 100),
                'total' => $group_total
            );
        }
        
        $data['statistic_data'] =  $statistic_results;
        
        // Etsitään suurin total-arvo, jota käytetään leveyksien laskennassa.
        $max_total = 0;
        
        foreach ($data['statistic_data'] as $row) {
            $max_total = max($max_total, (int)$row['total']);
        }
        $data['max_total'] = $max_total;
        
        // Raja, jonka alapuolella teksti tulostetaan pylvään ulkopuolelle.
        $data['text_width_limit'] = 20;
        
        //Total count of territories
        $territory_uncovered_total = $this->territoryModel->getTerritoryCount('0', '4', '0', '0', $date_sw);
        $data['uncovered_total'] = $territory_uncovered_total;
        
        $territory_total = $this->territoryModel->getTerritoryCount('0', '0', '0', '0', $date_sw);
        $data['num_results'] = (int)($territory_uncovered_total / $territory_total * 100);
        
        return $data;
    }

	/* Näyttää piirakkadiagrammin tilastotiedoista */
	public function display_pie_chart() {
		$session = session(); 

        //Hae tilastotiedot
        $data = $this->get_statistic_data();
        
        // Näytetään piirakkakuvioäyttö uudelleen, jos kv-täppä vaihtuu
      	$session->set('date_sel', 8);
        
        $data['legend_items'] = $this->get_pie_legend_items(
            $data['statistic_data'],
            $data['uncovered_total']
            );

        // näytä tiedot
		return view('pie_chart_view', $data);
    }

    private function get_pie_legend_items($statistic_data, $uncovered_total) {
        $pie_colors = array(
            '#247BA0', // Sininen
            '#70C1B3', // Turkoosi
            '#F3A712', // Meripihka
            '#8064A2', // Violetti
            '#E76F8A', // Roosa
            '#008F95', // Tumma turkoosi
            '#577590', // Sinertävä harmaa
            '#E07A5F', // Terrakotta
            '#7A9E45'  // Vihreä
        );
        
        $legend_items = array();
        
        foreach ($statistic_data as $index => $item) {
            $uncovered = (int) $item['uncovered'];
            
            $percentage = ($uncovered_total > 0)
            ? $uncovered / $uncovered_total * 100
            : 0;
            
            $color = $pie_colors[$index % count($pie_colors)];
            
            $legend_items[] = array(
                'name'       => $item['name'],
                'uncovered'  => $uncovered,
                'percentage' => $percentage,
                'color'      => $color
            );
        }
        
        return $legend_items;
    }

	/* Funktio, joka vaihtaa kierrosviikon alusta -asetuksen tilaa ja palauttaa edellisen näkymän. */
	public function circuit_week_start($param_checked) 
    {
		$session = session();
      
        //Vaihda kierrosviikon raja, jos parametrissa sama kuin session muuttujassa
        if ($session->get('limit_date_sw') == $param_checked) {
            if ($session->get('limit_date_sw') == '1') {
 				$session->set('limit_date_sw', '0');
                
            } else if ($session->get('limit_date_sw') == '0') {
 				$session->set('limit_date_sw', '1');
            }
        } else {
			$session->set('limit_date_sw', $param_checked);
        }
        
        $date_sel = $session->get('date_sel');

        switch ($date_sel) {
		    case 4: //takaisin palautuskehoitus-sivulle
				return $this->display_return_exhort();

			case 5: //takaisin merkitsemiskehoitus-sivulle
				return $this->display_mark_exhort();

			case 6: //kierrosvalvojan raportti
				return $this->circuit_report();

			case 7: //Tilasto
				return $this->display_statistics();

			case 8: //Piirakkadiagrammi
				return $this->display_pie_chart();
            
            default: //Takaisin pääsivulle
		        return $this->display(
					$session->get('sort_by'),
					$session->get('sort_order'),
					$session->get('chkbox_sel'),
					$session->get('date_sel'),
					$session->get('code_sel'),
					$session->get('filter')
				);
        }
    }
    
}