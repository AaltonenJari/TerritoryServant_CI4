<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
	public function search_event_data($fields, $alue_id, $archive_time, $event_date_order)
	{
		$limit = 48; // Pitää mahtua yhdelle sivulle.

		$fetch_columns = array_keys($fields);

		// Sallitut järjestyssuunnat.
		$event_date_order = (strtoupper($event_date_order) === 'ASC')
			? 'ASC'
			: 'DESC';

		$builder = $this->db->table('alue_events');

		$builder->select($fetch_columns)
			->where('event_alue', $alue_id)
			->limit($limit);

		// Haetaanko myös merkkaustapahtumat events-taulusta?
		$event_save_switch = session()->get('eventSaveSwitch');

		if ($event_save_switch == 0) {
			// Älä hae merkkaustapahtumia.
			$builder->where('event_type <=', 2);
		}

		if ($archive_time < 90) {
			$back_years = -1 * $archive_time;
			$back_years .= ' years';

			$date_back_years = strtotime($back_years);
			$limit_date = date('Y-m-d', $date_back_years);

			$builder->where('event_date >=', $limit_date);
		}

		$builder->join('person', 'event_user = person.person_id')
			->join('alue', 'event_alue = alue.alue_id')
			->orderBy('event_id', $event_date_order);

		$ret['rows'] = $builder->get()->getResult();

		return $ret;
	}
	
    public function get_latest_event_data($fetch_columns, $alue_id, $event_save_switch)
    {
        // Haetaan alueen tapahtumat.
        $builder = $this->db->table('alue_events');

        $builder->select($fetch_columns)
            ->where('event_alue', $alue_id);

        if ($event_save_switch > 0) {
            // Haetaan myös merkkaustapahtumat.
            $latestEvents = $this->db->table('alue_events')
                ->select('event_alue AS max_event_alue, MAX(event_id) AS max_event_id', false)
                ->groupBy('event_alue')
                ->getCompiledSelect();
        } else {
            // Haetaan vain lainaukset ja palautukset.
            $latestEvents = $this->db->table('alue_events')
                ->select('event_alue AS max_event_alue, MAX(event_id) AS max_event_id', false)
                ->whereIn('event_type', ['1', '2'])
                ->groupBy('event_alue')
                ->getCompiledSelect();
        }

        $builder->join(
            "($latestEvents) ee",
            'event_id = ee.max_event_id AND event_alue = ee.max_event_alue'
        );

        $rows = $builder->get()->getResult();

        return [
            'rows' => $rows,
            'num_rows' => count($rows)
        ];
    }
	
	private function tabulate_event_row(
		$event_row,
		$event_date_order,
		&$event_result_row,
		&$prev_event_type,
		&$ev,
		$last = false
	) {
		foreach ($event_row as $key => $value) {
			switch ($key) {

				case "alue_code":
					if (!$last) {
						if ($event_row->event_type == $prev_event_type) {
							// Käsitellään tilanne, jossa tapahtuma puuttuu.
							switch ($event_row->event_type) {
								case 1:
								case 3:
									if ($event_date_order == "ASC") {
										$ev[] = $event_result_row;
										$event_result_row = new \stdClass();
									}
									break;

								case 2:
								case 4:
									if ($event_date_order == "DESC") {
										$ev[] = $event_result_row;
										$event_result_row = new \stdClass();
									}
									break;
							}
						}
					}

					$event_result_row->code = $value;
					break;

				case "visit_method":
					switch ($event_row->event_type) {
						case 2:
						case 4:
							// Käyntitapa vain palautustapahtumille.
							$event_result_row->visit_method = $event_row->visit_method;
							break;
					}
					break;

				case "event_type":
					if ($event_date_order == "ASC") {
						if (empty($prev_event_type)) {
							switch ($event_row->event_type) {
								case 2:
								case 4:
									// Jos ensimmäinen rivi on palautustapahtuma,
									// ei näytetä sitä.
									$prev_event_type = $event_row->event_type;
									return;
							}
						}
					}
					break;

				case "event_date":
					$event_date = new \DateTime($value);

					switch ($event_row->event_type) {
						case 1:
						case 3:
							$event_result_row->taken =
								$event_date->format('j.n.Y');
							break;

						case 2:
						case 4:
							$event_result_row->returned =
								$event_date->format('j.n.Y');
							break;
					}
					break;

				case "person_name":
					break;

				case "person_lastname":
					if (
						empty($event_row->person_name)
						&& empty($event_row->person_lastname)
					) {
						$event_result_row->name = " ";
					} else {
						if (session()->get('namePresentation') == "0") {
							// 0 = etunimi sukunimi
							$name_delim = ' ';
							$event_result_row->name =
								$event_row->person_name . $name_delim . $value;
						} else {
							// 1 = sukunimi, etunimi
							$name_delim = ', ';

							if (!empty($value) && !empty($event_row->person_name)) {
								$event_result_row->name =
									$value . $name_delim . $event_row->person_name;
							} elseif (!empty($value)) {
								$event_result_row->name = $value;
							} elseif (!empty($event_row->person_name)) {
								$event_result_row->name = $event_row->person_name;
							}
						}
					}

					if ($event_date_order == "DESC") {
						if (!$last) {
							if (
								$event_row->event_type == "1"
								|| $event_row->event_type == "3"
							) {
								$ev[] = $event_result_row;
								$event_result_row = new \stdClass();
							}
						}
					}

					if ($event_date_order == "ASC") {
						if ($last) {
							if (
								$event_row->event_type == "1"
								|| $event_row->event_type == "3"
							) {
								$ev[] = $event_result_row;
							}
						} else {
							if (
								$event_row->event_type == "2"
								|| $event_row->event_type == "4"
							) {
								$ev[] = $event_result_row;
								$event_result_row = new \stdClass();
							}
						}
					}

					$prev_event_type = $event_row->event_type;
					break;
			}
		}
	}
	
	public function tabulate_alue_events($event_results, $event_date_order)
	{
		$ev = [];
		$event_result_row = new \stdClass();
		$prev_event_type = "0";

		foreach ($event_results['rows'] as $event_row) {
			$this->tabulate_event_row(
				$event_row,
				$event_date_order,
				$event_result_row,
				$prev_event_type,
				$ev
			);
		}

		// Tarkistetaan viimeinen rivi.
		// Jos se on pariton, lisätään se mukaan.
		if (count($event_results['rows']) > 0) {
			$last_row = end($event_results['rows']);

			$this->tabulate_event_row(
				$last_row,
				$event_date_order,
				$event_result_row,
				$prev_event_type,
				$ev,
				true
			);
		}

		return $ev;
	}

	public function tabulate($events_data)
	{
		$tab_result_rows = [];

		$terr_count = count($events_data);

		// Haetaan alue, jolla on eniten tapahtumia.
		$maxEventCount = 0;

		foreach ($events_data as $alue) {
			$eventcount = count($alue);

			if ($eventcount > $maxEventCount) {
				$maxEventCount = $eventcount;
			}
		}

		// Käännetään tiedot siten, että rivit muunnetaan sarakkeiksi.
		for ($idx = 0; $idx < $maxEventCount; $idx++) {

			$tabrow_names = [];
			$tabrow_events = [];
			$tabrow_method = [];
			$tabrow = [];

			for ($ai = 0; $ai < $terr_count; $ai++) {

				// Asetetaan avaimet.
				$names_key = 'name_' . $ai;
				$taken_key = 'taken_' . $ai;
				$returned_key = 'returned_' . $ai;
				$visit_method_key = 'visit_method_' . $ai;

				if ($idx < count($events_data[$ai])) {

					$event = $events_data[$ai][$idx];

					$names_value = $event->name;

					$visit_method_value = "";

					if (property_exists($event, 'taken')) {
						$taken_value = $event->taken;
					} else {
						$taken_value = "";
					}

					if (property_exists($event, 'returned')) {
						$returned_value = $event->returned;

						// Käyntitapa poimitaan vain, jos alue on käyty.
						if (property_exists($event, 'visit_method')) {
							$visit_method_value = $event->visit_method;
						}
					} else {
						$returned_value = "";
					}

				} else {
					$names_value = "";
					$taken_value = "";
					$returned_value = "";
					$visit_method_value = "";
				}

				// Lisätään avaimet ja arvot taulukkoon.
				$tabrow_names[$names_key] = $names_value;
				$tabrow_events[$taken_key] = $taken_value;
				$tabrow_events[$returned_key] = $returned_value;
				$tabrow_method[$visit_method_key] = $visit_method_value;
			}

			$tabrow['names'] = $tabrow_names;
			$tabrow['dates'] = $tabrow_events;
			$tabrow['method'] = $tabrow_method;

			$tab_result_rows[] = $tabrow;
		}

		return (object) $tab_result_rows;
	}
	public function get_terr_codes()
	{
		$builder = $this->db->table('alue');

		$rows = $builder->select('DISTINCT LEFT(alue_code, 1) AS letter', false)
			->orderBy('letter', 'ASC')
			->get()
			->getResult();

		return [
			'rows' => $rows
		];
	}

	public function get_latest_return_event_data($fetch_columns, $alue_id, $event_save_switch)
	{
		// Haetaan alueen viimeisin palautustapahtuma.
		$builder = $this->db->table('alue_events');

		$builder->select($fetch_columns)
			->where('event_alue', $alue_id);

		if ($event_save_switch > 0) {
			// Haetaan myös merkkaustapahtumat (palautukset 2 ja 4).
			$latestEvents = $this->db->table('alue_events')
				->select(
					'event_alue AS max_event_alue, MAX(event_id) AS max_event_id',
					false
				)
				->whereIn('event_type', ['2', '4'])
				->groupBy('event_alue')
				->getCompiledSelect();

		} else {
			// Haetaan vain varsinaiset palautustapahtumat (tyyppi 2).
			$latestEvents = $this->db->table('alue_events')
				->select(
					'event_alue AS max_event_alue, MAX(event_id) AS max_event_id',
					false
				)
				->where('event_type', '2')
				->groupBy('event_alue')
				->getCompiledSelect();
		}

		$builder->join(
			"($latestEvents) ee",
			'event_id = ee.max_event_id AND event_alue = ee.max_event_alue'
		);

		$rows = $builder->get()->getResult();

		return [
			'rows' => $rows,
			'num_rows' => count($rows)
		];
	}
	
	public function modifyEvent($event_data, $operation)
	{
		switch ((string) $operation) {
			case "1":
			case "3":
				return $this->insertEvent($event_data);

			case "2":
			case "4":
				return $this->deleteEvent($event_data['event_id']);

			default:
				return false;
		}
	}

	public function insertEvent($data)
	{
		return $this->db->table('alue_events')->insert($data);
	}

	public function deleteEvent($event_id)
	{
		return $this->db->table('alue_events')
			->where('event_id', $event_id)
			->delete();
	}

	public function search_headers($fields, $code, $limit, $offset)
	{
		$fetch_columns = array();

		foreach ($fields as $field_name => $field_display) {
			$fetch_columns[] = $field_name;
		}

		// Results query
		$query = $this->db->table('alue')
			->select($fetch_columns)
			->like('alue_code', $code)
			->limit($limit, $offset)
			->orderBy("SUBSTR(alue_code FROM 1 FOR 1)", "ASC", false)
			->orderBy("CAST(SUBSTR(alue_code FROM 2) AS UNSIGNED)", "ASC", false);

		$ret['rows'] = $query->get()->getResult();

		// Count query
		$ret['num_rows'] = count($ret['rows']);

		return $ret;
	}

	public function delete_events($limit_date)
	{
		// Suorita poisto
		$this->db->table('alue_events')
			->where('event_date <', $limit_date)
			->delete();

		// Tarkista mahdollinen tietokantavirhe
		$error = $this->db->error();

		if ($error['code'] !== 0) {
			log_message(
				'error',
				'Virhe poistettaessa tapahtumia: ' . $error['message']
			);
			return null;
		}

		// Poistettujen rivien määrä
		$removed_count = $this->db->affectedRows();

		// Päivitetään alueiden lainassa-kenttä
		$this->update_lainassa_status_after_delete();

		return $removed_count;
	}

	private function update_lainassa_status_after_delete()
	{
		$this->db->query("
			UPDATE alue a
			LEFT JOIN alue_events e ON a.alue_id = e.event_alue
			SET a.lainassa = 0
			WHERE e.event_id IS NULL
		");
	}    
    
	public function delete_persons_having_no_events()
	{
		// 1. Laske poistettavat rivit
		$count_sql = "
			SELECT COUNT(*) AS cnt
			FROM person p
			WHERE NOT EXISTS (
				SELECT 1 FROM alue_events e
				WHERE e.event_user = p.person_id
			)
		";

		$query = $this->db->query($count_sql);
		$count = (int) $query->getRow()->cnt;

		// Jos mitään ei ole poistettavana
		if ($count === 0) {
			return 0;
		}

		// 2. Suorita varsinainen poisto
		$delete_sql = "
			DELETE FROM person
			WHERE NOT EXISTS (
				SELECT 1 FROM alue_events e
				WHERE e.event_user = person.person_id
			)
		";

		$result = $this->db->query($delete_sql);

		if ($result === false) {
			$error = $this->db->error();

			log_message(
				'error',
				'Virhe poistettaessa henkilöitä: ' . $error['message']
			);

			return null;
		}

		// Palauta poistettujen määrä
		return $count;
	}

}