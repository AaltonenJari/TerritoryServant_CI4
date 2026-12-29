<?php

namespace App\Controllers;

use App\Models\TerritoryModel;
use App\Models\EventModel;
use App\Models\PersonModel;
use App\Libraries\UndoRedoStack;

class TerritoryMarkupController extends BaseController
{
    protected $territoryModel;
    protected $eventModel;
    protected $personModel;
    protected $undoRedoStack;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);

        // Load any additional libraries or helpers if needed
        helper('territory');

        $this->territoryModel = new TerritoryModel();
        $this->eventModel = new EventModel();
        $this->personModel = new PersonModel();
        $this->undoRedoStack = new UndoRedoStack();
    }

   	public function update()
	{
		$request = $this->request;
		$session = session();

		// Aluenumeron haku: ensin GET, sitten POST.
		$terr_nbr = $request->getGet('terr');

		if ($terr_nbr === null) {
			$terr_nbr = $request->getPost('terr');
		}

		if ($terr_nbr === null) {
			$terr_nbr = $request->getPost('alue_code');
		}

		if (!$terr_nbr) {
			throw new \CodeIgniter\Exceptions\PageNotFoundException(
				'Territory not specified'
			);
		}

		// Suodattimen haku.
		$tmp = $request->getGet('filter');
		$filter = ($tmp !== null) ? $tmp : $request->getPost('filter');

		// Tallennetaan näkymän suodatin istuntoon.
		$session->set('filter', $filter);

		$columns = [
			'alue_id',
			'alue_code',
			'alue_detail',
			'alue_location',
			'lainassa',
			'alue_lastdate',
			'e.last_event_date',
			'e.event_type',
			'e.visit_method',
			'person_name',
			'person_lastname'
		];

		$territory_row = $this->territoryModel->get_latest_territory_row($columns, $terr_nbr);

		if (!$territory_row) {
			throw new \CodeIgniter\Exceptions\PageNotFoundException(
				'Territory not found'
			);
		}

		$data = [];

		$data['alue_code'] = $territory_row->alue_code;
		$data['alue_detail'] = $territory_row->alue_detail;
		$data['alue_location'] = $territory_row->alue_location;
		$data['lainassa'] = $territory_row->lainassa;
		$data['alue_lastdate'] = formatDate($territory_row->alue_lastdate);

		// Uusi lainaustapahtuma? Aseta luukutus-täppä tyhjäksi.
		if ($territory_row->lainassa == 0) {
			$data['luukutus'] = 0;
		} else {
			$data['luukutus'] = $territory_row->visit_method;
		}

		// Jos alueella ei ole tapahtumia, käytä alueen viimeisintä käyntipäivää.
		$event_count = $this->territoryModel->get_territory_event_count(
			$territory_row->alue_id
		);

		if ($event_count > 0) {
			$data['event_last_date'] = formatDate($territory_row->event_last_date);
			$data['mark_date'] = formatDate($territory_row->mark_date);
		} else {
			$data['event_last_date'] = formatDate($territory_row->alue_lastdate);
			$data['mark_date'] = formatDate($territory_row->alue_lastdate);
		}

		$data['return_type'] = $territory_row->return_type;
		$data['mark_type'] = $territory_row->mark_type;
		$data['name'] = $territory_row->name;

		$data['lenders'] = $this->get_lenders();

		$data['saved_height'] = session()->get('table_height');

		return view('terr_mark', $data);
	}
	
    private function get_lenders()
	{
		$person_fields = [
			'person_name'     => 'etunimi',
			'person_lastname' => 'sukunimi',
			'person_group'    => 'ryhmä'
		];

		// Haetaan lainaajien nimet.
		$person_results = $this->personModel->search(
			$person_fields,
			'person_lastname',
			'ASC',
			'A'
		);

		// Muokataan haetut tiedot näytölle sopiviksi.
		$lenders = $this->create_lender_rows($person_results);

		return $lenders;
	}

	private function create_lender_rows($results)
	{
		$options = [];
		$options[' '] = ' ';

		foreach ($results['rows'] as $person_row) {

			// Poimitaan vain aktiiviset lainaajat.
			if ($person_row->person_group > 0) {

				$resultrow = [];

				foreach ($person_row as $key => $value) {
					switch ($key) {

						case "person_name":
							break;

						case "person_lastname":
							if (session()->get('namePresentation') == "0") {
								// 0 = etunimi sukunimi
								// 1 = sukunimi, etunimi (oletus)
								$name_delim = ' ';
								$resultrow['name'] =
									$person_row->person_name . $name_delim . $value;
							} else {
								$name_delim = ', ';
								$resultrow['name'] =
									$value . $name_delim . $person_row->person_name;
							}

							$resultrow['show_name'] =
								$value . ' ' . $person_row->person_name;
							break;

						default:
							break;
					}
				}

				$options[$resultrow['name']] = $resultrow['show_name'];
			}
		}

		// Mahdollisuus lisätä uusi nimi.
		$options['uusinimi'] = 'uusinimi';

		return $options;
	}
 
	public function check_territory()
	{
		$request = $this->request;
		$session = session();

		$session->remove('validation_error');
		$action = $request->getPost('action');

		switch ($action) {

			case "Päivitä":

				if (!$this->verify_alue()) {
					// Validointi epäonnistui.
					return $this->update();
				}

				return $this->update_alue();

            case "Historia":

                $this->undoRedoStack = new UndoRedoStack();

                $session->set(
                    'undoRedoStack',
                    serialize($this->undoRedoStack)
                );

                $session->remove('error');

                return redirect()->to(
                    site_url('history/' . $request->getPost('alue_code'))
                );

			case "Paluu":

				// Palataan päänäytölle siinä tilassa,
				// jossa se oli ennen päivitystä.
                return redirect_to_territory_page();

            default:

				$msg = "Tunnistamaton toiminto.";

				$num_vars = count(
					explode('###', http_build_query($request->getPost(), '', '###'))
				);

				$max_num_vars = (int) ini_get('max_input_vars');

				if ($num_vars > $max_num_vars) {
					$msg .= " Input-parametreja on enemmän kuin " . $max_num_vars;
				}

				$session->setFlashdata('error', $msg);

				return $this->update();
		}

		return redirect()->back();
	}
	
	public function verify_alue(): bool
	{
		$request = $this->request;
		$session = session();

		$lainassa_uusi = $request->getPost('dlainassa') ? 1 : 0;
		$luukutus_uusi = $request->getPost('dluukutus') ? 1 : 0;

		$session->set([
			'lainassa_uusi' => $lainassa_uusi,
			'luukutus_uusi' => $luukutus_uusi
		]);

		$lainassa_vanha = $request->getPost('lainassa_old');
		$julistaja_uusi = $request->getPost('djnimi');
		$julistaja_vanha = $request->getPost('jnimi_old');

		$pvm_uusi_raw = $request->getPost('dmerk');
		$pvm_vanha_raw = $request->getPost('lastdate_old');

		$validation = \Config\Services::validation();

		// Tarkistetaan, että uusi päivämäärä on annettu.
		if (empty(trim((string) $pvm_uusi_raw))) {
			$validation->setError('djnimi', 'Päivämäärä puuttuu');
			$session->setFlashdata('error', 'Päivämäärä puuttuu. Yritä uudelleen.');
			$session->set('validation_error', true);
			return false;
		}

		try {
			$pvm_uusi_date = new \DateTime($pvm_uusi_raw);
			$pvm_vanha_date = new \DateTime($pvm_vanha_raw);
		} catch (\Exception $e) {
			$validation->setError('djnimi', 'Päivämäärä virheellinen');
			$session->setFlashdata('error', 'Päivämäärä virheellinen. Yritä uudelleen.');
			$session->set('validation_error', true);
			return false;
		}

		$today = new \DateTime('today');

		$pvm_uusi = $pvm_uusi_date->format('j.n.Y');
		$pvm_vanha = $pvm_vanha_date->format('j.n.Y');

		if ($pvm_uusi_date > $today) {
			$validation->setError('djnimi', 'Päivämäärä ' . $pvm_uusi . ' virheellinen');
			$session->setFlashdata('error', 'Et voi merkitä korttia tulevaisuuden päivälle');
			$session->set('validation_error', true);
			return false;

		} elseif ($lainassa_vanha == '0' && $lainassa_uusi == '0') {
			$validation->setError('djnimi', 'Väärä lainassa-koodi!');
			$session->setFlashdata('error', 'Palautat palautunutta korttia. Yritä uudelleen.');
			$session->set('validation_error', true);
			return false;

		} elseif ($lainassa_uusi == '1' && empty($julistaja_uusi)) {
			$validation->setError('djnimi', 'Lainaajan nimi tyhjä!');
			$session->setFlashdata('error', 'Lainaajan nimi tyhjä. Yritä uudelleen.');
			$session->set('validation_error', true);
			return false;

		} elseif (
			$lainassa_vanha == '1'
			&& $lainassa_uusi == '1'
			&& $julistaja_vanha == $julistaja_uusi
			&& $pvm_vanha_date == $pvm_uusi_date
		) {
			$validation->setError('djnimi', 'Kortti on jo merkitty!');
			$session->setFlashdata('error', 'Et voi merkitä korttia samalle henkilölle samalle päivälle uudelleen');
			$session->set('validation_error', true);
			return false;

		} elseif ($pvm_vanha_date > $pvm_uusi_date) {

			if ($pvm_vanha_date > $today) {
				return true;
			}

			$validation->setError('djnimi', 'Päivämäärä ' . $pvm_uusi . ' virheellinen');
			$session->setFlashdata('error', 'Et voi merkitä korttia vanhemmalle päivälle');
			$session->set('validation_error', true);
			return false;
		}

		$session->remove('error');

		return true;
	}
	
	private function update_alue()
	{
		$request = $this->request;
		$session = session();

		// Kirjataanko myös merkkaustapahtumat events-tauluun?
		$event_save_switch = $session->get('eventSaveSwitch');

		$alue_kayty = false;

		$alue_code = $request->getPost('alue_code');
		$alue_id = $this->territoryModel->get_terr_id($alue_code);
		if ($alue_id < 0) {
			throw new \CodeIgniter\Exceptions\PageNotFoundException(
				'Territory not found'
			);
		}

		// Haetaan henkilöiden tunnukset person-taulusta.
		$person_id_old = $this->personModel->getPersonId($request->getPost('jnimi_old'));
		$person_id_new = $this->personModel->getPersonId($request->getPost('djnimi'));

		$mark_date = new \DateTime($request->getPost('dmerk'));
		$new_lastdate = $mark_date->format('Y-m-d');

		$visit_method = $session->get('luukutus_uusi');
		$lainassa_uusi = $session->get('lainassa_uusi');

		if ($lainassa_uusi == "0") {
			// Palautus.
			$event_data_new = [
				'event_type' => "2",
				'event_date' => $new_lastdate,
				'event_user' => $person_id_old,
				'event_alue' => $alue_id,
				'visit_method' => $visit_method
			];

			$this->eventModel->modifyEvent($event_data_new, 1);

			// Merkitään alue käydyksi, palautuneeksi.
			$alue_kayty = true;

		} else {
			// Lainaus.
			if ($request->getPost('lainassa_old') == "1") {

				// Jos lainaaja vaihtuu.
				if ($person_id_old != $person_id_new) {

					// Lisätään palautumistapahtuma.
					$event_data_old = [
						'event_type' => "2",
						'event_date' => $new_lastdate,
						'event_user' => $person_id_old,
						'event_alue' => $alue_id,
						'visit_method' => $visit_method
					];

					$this->eventModel->modifyEvent($event_data_old, 1);

					$alue_kayty = true;

				} else {
					if ($event_save_switch > 0) {
						// Kirjataan myös merkkaus.
						$event_data_old = [
							'event_type' => "4",
							'event_date' => $new_lastdate,
							'event_user' => $person_id_old,
							'event_alue' => $alue_id,
							'visit_method' => $visit_method
						];

						$this->eventModel->modifyEvent($event_data_old, 1);
					}

					$alue_kayty = true;
				}
			}

			// Jos lainaaja vaihtuu.
			if ($person_id_old != $person_id_new) {

				$event_data_new = [
					'event_type' => "1",
					'event_date' => $new_lastdate,
					'event_user' => $person_id_new,
					'event_alue' => $alue_id,
					'visit_method' => $visit_method
				];

				$this->eventModel->modifyEvent($event_data_new, 1);

			} elseif ($event_save_switch > 0) {

				// Kirjataan myös merkkaus.
				$event_data_new = [
					'event_type' => "3",
					'event_date' => $new_lastdate,
					'event_user' => $person_id_new,
					'event_alue' => $alue_id,
					'visit_method' => 0
				];

				$this->eventModel->modifyEvent($event_data_new, 1);
			}
		}

		// Päivitetään alueen tiedot.
		if ($alue_kayty && $visit_method == 0) {
			$data = [
				'lainassa' => $lainassa_uusi,
				'alue_lastdate' => $new_lastdate
			];
		} else {
			$data = [
				'lainassa' => $lainassa_uusi
			];
		}

		$this->territoryModel->updateTerritory($data, $alue_code);

		// Palataan päänäytölle siinä tilassa,
		// jossa se oli ennen päivitystä.
        return redirect_to_territory_page();
	}
}