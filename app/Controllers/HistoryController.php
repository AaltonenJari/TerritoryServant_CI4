<?php

namespace App\Controllers;

use App\Models\TerritoryModel;
use App\Models\EventModel;
use App\Libraries\UndoRedoStack;

class HistoryController extends BaseController
{
    protected $eventModel;
    protected $undoRedoStack;
    protected $territoryModel;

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
		$this->undoRedoStack = new UndoRedoStack();
    }

	public function territory_history($terr_nbr, $main_display = "territory_view")
	{
		$session = session();

		// Haetaan alueen tunnus.
		$columns = [
			'alue_id',
			'alue_code'
		];

		$resultrow = $this->territoryModel->get_alue_row(
			$columns,
			$terr_nbr
		);

		if (!$resultrow) {
			throw new \CodeIgniter\Exceptions\PageNotFoundException(
				'Territory not found'
			);
		}

		$event_order = "DESC";

		$event_fields = [
			'alue_code'       => 'alue_koodi',
			'event_type'      => 'event_tyyppi',
			'visit_method'    => 'luukutettu',
			'event_date'      => 'event_date',
			'person_name'     => 'etunimi',
			'person_lastname' => 'sukunimi'
		];

		// Haetaan alueen tapahtumat.
		$event_results = $this->eventModel->search_event_data(
			$event_fields,
			$resultrow['alue_id'],
			$session->get('archiveYears'),
			$event_order
		);

		// print_r($event_results);
		// Onko poistettavia tapahtumia?
		$data['can_remove'] = !empty($event_results['rows']);

     	$events_alue = $this->eventModel->tabulate_alue_events(
			$event_results,
			$event_order
		);

		$events_data = [];
		$events_data[] = $events_alue;

		$data['terr_nbr'] = $terr_nbr;
		$data['main_display'] = $main_display;
		$data['event_data'] = $this->eventModel->tabulate($events_data);

		// Undo/redo-tilanne.
		$undoRedoStack = unserialize(
			$session->get('undoRedoStack')
		);

		$data['can_undo'] = $undoRedoStack->can_undo();
		$data['can_redo'] = $undoRedoStack->can_redo();

		$data['saved_height'] = $session->get('table_height');

		return view('terr_history', $data);
	}
	
	public function check_history($terr_nbr, $main_display = "territory_view")
	{
		$session = session();
		$request = $this->request;

		// Palautetaan UndoRedoStack istunnosta.
		$stored_stack = $session->get('undoRedoStack');

		if ($stored_stack !== null) {
			$stack = unserialize($stored_stack);

			if ($stack instanceof UndoRedoStack) {
				$this->undoRedoStack = $stack;
			}
		}

		$action = $request->getPost('action');

		switch ($action) {

			case "Poista":
			case "Remove":

				$event_data = $this->remove_event($terr_nbr, 2);

				// Tapahtuman tiedot muistiin.
				$this->undoRedoStack->execute($event_data);

				$session->set(
					'undoRedoStack',
					serialize($this->undoRedoStack)
				);

				return $this->territory_history($terr_nbr, $main_display);


			case "Undo":

				if ($this->undoRedoStack->can_undo()) {

					$event_data = $this->undoRedoStack->undo();

					$this->add_event($terr_nbr, $event_data);

					$session->set(
						'undoRedoStack',
						serialize($this->undoRedoStack)
					);

				} else {
					$session->setFlashdata('error', "Can't undo.");
				}

				return $this->territory_history($terr_nbr, $main_display);


			case "Redo":

				if ($this->undoRedoStack->can_redo()) {

					$event_data = $this->undoRedoStack->redo();

					$event_data_deleted = $this->remove_event($terr_nbr, 4);

					$session->set(
						'undoRedoStack',
						serialize($this->undoRedoStack)
					);

				} else {
					$session->setFlashdata('error', "Can't redo.");
				}

				return $this->territory_history($terr_nbr, $main_display);


			case "Paluu":
			case "Return":

				// Palataan aiempaan näkymään.
				if ($main_display == "event_view") {

					$code = $session->get('page_code');
					$offset = $session->get('page_offset');
					echo "code: $code, offset: $offset"; // Debug output
                    // Palataan tapahtumanäytölle siinä tilassa, jossa se oli ennen päivitystä.
					return redirect_to_event_page($code, $offset);

				} 

				// Palataan aluenäkymän päänäytölle siinä tilassa,
				// jossa se oli ennen päivitystä.
                 return redirect_to_territory_page();


			default:

				$msg = "Tunnistamaton toiminto";

				$num_vars = count(
					explode(
						'###',
						http_build_query($request->getPost(), '', '###')
					)
				);

				$max_num_vars = (int) ini_get('max_input_vars');

				if ($num_vars > $max_num_vars) {
					$msg .= " Input-parametreja on enemmän kuin " . $max_num_vars;
				}

				$session->setFlashdata('error', $msg);

				return $this->territory_history($terr_nbr, $main_display);
		}
	}
	
	private function remove_event($terr_nbr, $operation)
	{
		// Haetaanko myös merkkaustapahtumat events-taulusta?
		$event_save_switch = session()->get('eventSaveSwitch');

		// Haetaan alueen tiedot.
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

		$territory_row = $this->territoryModel->get_latest_territory_row(
			$columns,
			$terr_nbr
		);

		if (!$territory_row) {
			throw new \CodeIgniter\Exceptions\PageNotFoundException(
				'Territory not found'
			);
		}

		$alue_id = $territory_row->alue_id;
		$alue_lastdate = $territory_row->alue_lastdate;
		$alue_lastdate_date = new \DateTime($alue_lastdate);

		// Tapahtuman hakukentät.
		$columns_event = [
			'event_id',
			'event_type',
			'event_date',
			'event_user',
			'event_alue',
			'visit_method'
		];

		if ($event_save_switch == 0) {

			// Haetaan viimeisin tapahtumarivi.
			$results2 = $this->eventModel->get_latest_event_data(
				$columns_event,
				$alue_id,
				1
			);

			if (count($results2['rows']) > 0) {
				$resultrow2 = $results2['rows'][0];
				$event_type_latest = $resultrow2->event_type;
				$event_date_latest = $resultrow2->event_date;
			} else {
				$event_date_latest = get_default_return_date();
				$event_type_latest = 2;
			}

			if ($event_type_latest > 2) {

				// Jos viimeisin on merkkaustapahtuma,
				// haetaan viimeisin palautustapahtuma.
				$results3 = $this->eventModel->get_latest_return_event_data(
					$columns_event,
					$alue_id,
					0
				);

				if (count($results3['rows']) > 0) {
					$resultrow3 = $results3['rows'][0];
					$event_date_returned = $resultrow3->event_date;
				} else {
					$event_date_returned = get_default_return_date();
				}

				$this->remove_terr_mark_events(
					$alue_id,
					$event_date_latest,
					$event_date_returned,
					$operation
				);
			}
		}

		// Haetaan alueen viimeisin tapahtuma.
		$results = $this->eventModel->get_latest_event_data(
			$columns_event,
			$alue_id,
			$event_save_switch
		);

		if (count($results['rows']) === 0) {
			throw new \RuntimeException(
				'No event found for territory ' . $terr_nbr
			);
		}

		$resultrow = $results['rows'][0];

		$event_data = [
			'event_type' => $resultrow->event_type,
			'event_date' => $resultrow->event_date,
			'event_user' => $resultrow->event_user,
			'event_alue' => $resultrow->event_alue,
			'alue_lastdate' => $alue_lastdate_date->format('Y-m-d'),
			'visit_method' => $resultrow->visit_method
		];

		// Poistettavan tapahtuman tunnistetiedot.
		$event_data_new = [
			'event_id' => $resultrow->event_id,
			'event_alue' => $resultrow->event_alue
		];

		$this->eventModel->modifyEvent($event_data_new, $operation);

		// Poiston jälkeen haetaan viimeisin tapahtuma uudelleen.
		$results2 = $this->eventModel->get_latest_event_data(
			$columns_event,
			$alue_id,
			$event_save_switch
		);

		if (count($results2['rows']) > 0) {

			$resultrow2 = $results2['rows'][0];

			switch ($resultrow2->event_type) {

				case 1:
				case 3:

					$results3 = $this->eventModel->get_latest_return_event_data(
						$columns_event,
						$alue_id,
						$event_save_switch
					);

					if (count($results3['rows']) > 0) {
						$resultrow3 = $results3['rows'][0];
						$terr_mark_date = $resultrow3->event_date;
					} else {
						$terr_mark_date = get_default_return_date();
					}

					$data = [
						'lainassa' => '1',
						'alue_lastdate' => $terr_mark_date
					];

					$this->territoryModel->updateTerritory(
						$data,
						$terr_nbr
					);

					break;

				case 2:
				case 4:

					$data = [
						'lainassa' => '0',
						'alue_lastdate' => $resultrow2->event_date
					];

					$this->territoryModel->updateTerritory(
						$data,
						$terr_nbr
					);

					break;

				default:
					break;
			}

		} else {

			$data = [
				'lainassa' => '0',
				'alue_lastdate' => get_default_return_date()
			];

			$this->territoryModel->updateTerritory(
				$data,
				$terr_nbr
			);
		}

		return $event_data;
	}
	
	private function add_event($terr_nbr, $event_history_data)
	{
		// Haetaanko myös merkkaustapahtumat events-taulusta?
		$event_save_switch = session()->get('eventSaveSwitch');

		// Haetaan alueen tunnus.
		$alue_id = $this->territoryModel->get_terr_id($terr_nbr);

		if ($alue_id < 0) {
			throw new \CodeIgniter\Exceptions\PageNotFoundException(
				'Territory not found'
			);
		}

		// Tapahtuman hakukentät.
		$columns_event = [
			'event_id',
			'event_type',
			'event_date',
			'event_user',
			'event_alue',
			'visit_method'
		];

		$event_data = [
			'event_type' => $event_history_data['event_type'],
			'event_date' => $event_history_data['event_date'],
			'event_user' => $event_history_data['event_user'],
			'event_alue' => $event_history_data['event_alue'],
			'visit_method' => $event_history_data['visit_method']
		];

		// Lisätään tapahtuma.
		$this->eventModel->modifyEvent($event_data, 3);

		$alue_lastdate = $event_history_data['alue_lastdate'];
		$event_last_date = $event_history_data['event_date'];

		// Muuttujat päivämäärävertailua varten.
		$alue_lastdate_datetype = new \DateTime($alue_lastdate);
		$event_last_date_datetype = new \DateTime($event_last_date);

		// Lisäyksen jälkeen haetaan viimeisin tapahtuma.
		$results2 = $this->eventModel->get_latest_event_data(
			$columns_event,
			$alue_id,
			$event_save_switch
		);

		if (count($results2['rows']) === 0) {
			throw new \RuntimeException(
				'No event found after restoring event for territory ' . $terr_nbr
			);
		}

		$resultrow2 = $results2['rows'][0];

		switch ($resultrow2->event_type) {

			case 1:
			case 3:

				if ($alue_lastdate_datetype > $event_last_date_datetype) {
					$data = [
						'lainassa' => '1',
						'alue_lastdate' => $alue_lastdate
					];
				} else {
					$data = [
						'lainassa' => '1'
					];
				}

				$this->territoryModel->updateTerritory($data, $terr_nbr);
				break;

			case 2:
			case 4:

				$data = [
					'lainassa' => '0',
					'alue_lastdate' => $alue_lastdate
				];

				$this->territoryModel->updateTerritory($data, $terr_nbr);
				break;

			default:
				break;
		}

		return;
	}

	private function remove_terr_mark_events(
		$territory_id,
		$territory_lastdate,
		$territory_event_lastdate,
		$operation
	) {
		// Muuttujat päivämäärävertailua varten.
		$alue_lastdate = new \DateTime($territory_lastdate);
		$event_last_date = new \DateTime($territory_event_lastdate);

		if ($alue_lastdate > $event_last_date) {

			// Poistetaan alueen merkkaustapahtumat.
			$event_type = 9;

			do {
				// Haetaan alueen viimeisin tapahtuma.
				$columns_event = [
					'event_id',
					'event_type',
					'event_date',
					'event_user',
					'event_alue'
				];

				$alue_id = $territory_id;

				// Haetaan tapahtumarivi ennen poistoa.
				$results2 = $this->eventModel->get_latest_event_data(
					$columns_event,
					$alue_id,
					1
				);

				if (count($results2['rows']) === 0) {
					break;
				}

				$resultrow2 = $results2['rows'][0];

				$event_type = $resultrow2->event_type;
				$event_date = new \DateTime($resultrow2->event_date);

				if ($event_type > 2) {

					if ($event_type == 4) {

						// Tuodaan viimeinen käyntipäivä aluetietoihin.
						if ($event_date > $alue_lastdate) {

							$data = [
								'alue_lastdate' => $resultrow2->event_date
							];

							$this->territoryModel->updateTerritory(
								$data,
								$territory_id
							);

							$alue_lastdate = $event_date;
						}
					}

					// Poistetaan tapahtuma.
					$this->eventModel->deleteEvent($resultrow2->event_id);
				}

			} while ($event_type > 2);
		}
	}
}
