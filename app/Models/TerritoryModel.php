<?php

namespace App\Models;

use CodeIgniter\Model;

class TerritoryModel extends Model
{
    protected $table = 'alue';
    protected $primaryKey = 'alue_id';

    /**
     * Muodostaa alikyselyn, joka hakee jokaiselta alueelta
     * viimeisimmän annetun tapahtumatyypin tapahtuman.
     */
    private function buildLastEventSubquery($types, $visitMethodFilter = null)
    {
        $builder = $this->db->table('alue_events');

        $builder->select('event_alue, MAX(event_id) AS max_event_id')
            ->whereIn('event_type', $types);

        if ($visitMethodFilter !== null) {
            $builder->where('visit_method', $visitMethodFilter);
        }

        $builder->groupBy('event_alue');

        return $builder->getCompiledSelect();
    }
	
	
    public function search(
        $fields,
        $sort_by,
        $sort_order,
        $chkbox_sel,
        $date_sel,
        $code_sel = '0',
        $bt_switch = '0',
        $date_switch = '0',
        $hide_visit_method_event = false
    ) {
        $sort_order = ($sort_order == 'desc') ? 'desc' : 'asc';

		// Muodostetaan sallittujen lajittelukenttien lista.
		$sort_columns = [];

		foreach ($fields as $field_name => $field_display) {
			if (stripos($field_name, ' AS ') !== false) {
				$parts = preg_split('/\s+AS\s+/i', $field_name);
				$alias = trim($parts[1]);
				$sort_columns[] = $alias;
			} elseif ($field_display == 'sukunimi') {
				$sort_columns[] = 'name';
			} else {
				$sort_columns[] = $field_name;
			}
		}

		$sort_columns[] = 'terr_group';

		$sort_by = in_array($sort_by, $sort_columns)
			? $sort_by
			: 'alue_code';

		// Haettavat sarakkeet.
		$fetch_columns = array_keys($fields);

		// Viimeisin lainaustapahtuma per alue.
		$lastLoan = $this->buildLastEventSubquery(['1', '3']);

		// Viimeisin palautustapahtuma per alue.
		$lastReturn = $this->buildLastEventSubquery(
			['2', '4'],
			$hide_visit_method_event ? 0 : null
		);

		// Muodostetaan kysely.
		$builder = $this->db->table('alue');

		$builder->select($fetch_columns)
			->join("($lastLoan) ll", 'll.event_alue = alue.alue_id', 'left')
			->join('alue_events e', 'e.event_id = ll.max_event_id', 'left')
			->join("($lastReturn) lr", 'lr.event_alue = alue.alue_id', 'left')
			->join('alue_events e2', 'e2.event_id = lr.max_event_id', 'left')
			->join('person', 'person.person_id = e.event_user', 'left');

		// Lainassa = false.
		if ($chkbox_sel == '1') {
			$builder->where('lainassa', '0');
		}

		// Lainassa = true.
		if ($chkbox_sel == '2') {
			$builder->where('lainassa', '1');
		}

		// Päivämäärän lähtökohta.
		if ($date_switch == '0') {
			$srchDate = '';
		} else {
			$circuitWeekStart = session()->get('circuitWeekStart');

			$dateObject = date_create_from_format('j.n.Y', $circuitWeekStart);

			$srchDate = $dateObject
				? date_format($dateObject, 'Y-m-d')
				: '';
		}

		// Päivämäärärajaus.
		switch ($date_sel) {
			case 0:
				// Ei rajausta.
				break;

			case 1:
			case 6:
				// Viimeisin palautus yli 12 kuukautta sitten.
				$limit_date = date(
					'Y-m-d',
					strtotime($srchDate . ' -12 months')
				);

				$builder->groupStart()
					->where('e2.event_date <=', $limit_date)
					->orWhere('e2.event_date IS NULL', null, false)
					->groupEnd();
				break;

			case 2:
				// Viimeisin palautus yli 4 kuukautta sitten.
				$limit_date = date(
					'Y-m-d',
					strtotime($srchDate . ' -4 months')
				);

				$builder->groupStart()
					->where('e2.event_date <=', $limit_date)
					->orWhere('e2.event_date IS NULL', null, false)
					->groupEnd();
				break;

			case 3:
				// Viimeisin palautus yli 6 kuukautta sitten.
				$limit_date = date(
					'Y-m-d',
					strtotime($srchDate . ' -6 months')
				);

				$builder->groupStart()
					->where('e2.event_date <=', $limit_date)
					->orWhere('e2.event_date IS NULL', null, false)
					->groupEnd();
				break;

			case 4:
				// Viimeisin lainaustapahtuma yli 12 kuukautta sitten.
				$limit_date = date(
					'Y-m-d',
					strtotime($srchDate . ' -12 months')
				);

				$builder->groupStart()
					->where('e.event_date <=', $limit_date)
					->orWhere('e.event_date IS NULL', null, false)
					->groupEnd();
				break;

			case 5:
				// Lainaustapahtuma ja palautustapahtuma yli 4 kuukautta sitten.
				$limit_date = date(
					'Y-m-d',
					strtotime($srchDate . ' -4 months')
				);

				$builder->where('e.event_date <=', $limit_date);

				$builder->groupStart()
					->where('e2.event_date <=', $limit_date)
					->orWhere('e2.event_date IS NULL', null, false)
					->groupEnd();
				break;

			default:
				// Ei rajausta.
				break;
		}

		// Ei mukaan poistettuja alueita.
		$builder->where('alue_group <>', 99);

		// Alueryhmärajaus.
		if ($code_sel != '0') {
			$builder->like('alue_code', $code_sel);
		}

		// Otetaanko liikealueet mukaan?
		if ($bt_switch == '0') {
			$builder->notLike('alue_code', 'L');
		}

		// Lajittelu.
		// Kolmas parametri false estää CI4:ää käsittelemästä
		// SQL-funktioita tavallisina sarakeniminä.
		switch ($sort_by) {
			case 'alue_code':
				$builder->orderBy(
					'SUBSTR(alue_code FROM 1 FOR 1)',
					$sort_order,
					false
				);
				$builder->orderBy(
					'CAST(SUBSTR(alue_code FROM 2) AS UNSIGNED)',
					$sort_order,
					false
				);
				break;

			case 'alue_detail':
			case 'alue_location':
				$builder->orderBy($sort_by, $sort_order);
				$builder->orderBy(
					'SUBSTR(alue_code FROM 1 FOR 1)',
					'ASC',
					false
				);
				$builder->orderBy(
					'CAST(SUBSTR(alue_code FROM 2) AS UNSIGNED)',
					'ASC',
					false
				);
				break;

			case 'lainassa':
				$builder->orderBy($sort_by, $sort_order);

				if ($chkbox_sel == '1') {
					// Seurakunnassa olevat ensin käyntipäivän mukaan.
					$builder->orderBy('alue_lastdate', 'ASC');
					$builder->orderBy(
						'SUBSTR(alue_code FROM 1 FOR 1)',
						'ASC',
						false
					);
					$builder->orderBy(
						'CAST(SUBSTR(alue_code FROM 2) AS UNSIGNED)',
						'ASC',
						false
					);
				} else {
					// Lainassa olevat ensin henkilön nimen mukaan.
					$builder->orderBy('person_lastname', $sort_order);
					$builder->orderBy('person_name', $sort_order);
					$builder->orderBy('alue_lastdate', 'ASC');
					$builder->orderBy(
						'SUBSTR(alue_code FROM 1 FOR 1)',
						'ASC',
						false
					);
					$builder->orderBy(
						'CAST(SUBSTR(alue_code FROM 2) AS UNSIGNED)',
						'ASC',
						false
					);
				}
				break;

			case 'event_last_date_returned':
				$builder->orderBy($sort_by, $sort_order);
				$builder->orderBy(
					'SUBSTR(alue_code FROM 1 FOR 1)',
					'ASC',
					false
				);
				$builder->orderBy(
					'CAST(SUBSTR(alue_code FROM 2) AS UNSIGNED)',
					'ASC',
					false
				);
				break;

			case 'event_last_date_lent':
				$builder->orderBy('lainassa', 'DESC');
				$builder->orderBy($sort_by, $sort_order);
				$builder->orderBy(
					'SUBSTR(alue_code FROM 1 FOR 1)',
					'ASC',
					false
				);
				$builder->orderBy(
					'CAST(SUBSTR(alue_code FROM 2) AS UNSIGNED)',
					'ASC',
					false
				);
				break;

			case 'name':
				$builder->orderBy('lainassa', 'DESC');
				$builder->orderBy('person_lastname', $sort_order);
				$builder->orderBy('person_name', $sort_order);
				$builder->orderBy(
					'SUBSTR(alue_code FROM 1 FOR 1)',
					'ASC',
					false
				);
				$builder->orderBy(
					'CAST(SUBSTR(alue_code FROM 2) AS UNSIGNED)',
					'ASC',
					false
				);
				break;

			case 'terr_group':
				$builder->orderBy(
					'SUBSTR(alue_code FROM 1 FOR 1)',
					'ASC',
					false
				);
				$builder->orderBy('alue_lastdate', 'ASC');
				$builder->orderBy(
					'CAST(SUBSTR(alue_code FROM 2) AS UNSIGNED)',
					'ASC',
					false
				);
				break;

			default:
				$builder->orderBy(
					'SUBSTR(alue_code FROM 1 FOR 1)',
					$sort_order,
					false
				);
				$builder->orderBy(
					'CAST(SUBSTR(alue_code FROM 2) AS UNSIGNED)',
					$sort_order,
					false
				);
				break;
		}

		// Suoritetaan kysely.
		$rows = $builder->get()->getResult();

		return [
			'rows' => $rows,
			'num_rows' => count($rows)
		];
    }
	
	
	public function getTerritoryCount(
		$chkbox_sel,
		$date_sel,
		$code_sel = '0',
		$bt_switch = '0',
		$date_switch = '0'
	) {
		// Viimeisin lainaustapahtuma per alue.
		$lastLoan = $this->buildLastEventSubquery(['1', '3']);

		// Viimeisin palautustapahtuma per alue.
		$lastReturn = $this->buildLastEventSubquery(['2', '4']);

		// Muodostetaan kysely.
		$builder = $this->db->table('alue');

		$builder->select('COUNT(*) AS count', false)
			->join("($lastLoan) ll", 'll.event_alue = alue.alue_id', 'left')
			->join('alue_events e', 'e.event_id = ll.max_event_id', 'left')
			->join("($lastReturn) lr", 'lr.event_alue = alue.alue_id', 'left')
			->join('alue_events e2', 'e2.event_id = lr.max_event_id', 'left')
			->join('person', 'person.person_id = e.event_user', 'left');

		// Lainassa = false.
		if ($chkbox_sel == '1') {
			$builder->where('lainassa', '0');
		}

		// Lainassa = true.
		if ($chkbox_sel == '2') {
			$builder->where('lainassa', '1');
		}

		// Päivämäärän lähtökohta.
		if ($date_switch == '0') {
			$srchDate = '';
		} else {
			$circuitWeekStart = session()->get('circuitWeekStart');

			$dateObject = date_create_from_format('j.n.Y', $circuitWeekStart);

			$srchDate = $dateObject
				? date_format($dateObject, 'Y-m-d')
				: '';
		}

		// Päivämäärärajaus.
		switch ($date_sel) {
			case 0:
				// Ei rajausta.
				break;

			case 1:
			case 6:
				// Viimeisin palautus yli 12 kuukautta sitten.
				$limit_date = date(
					'Y-m-d',
					strtotime($srchDate . ' -12 months')
				);

				$builder->groupStart()
					->where('e2.event_date <=', $limit_date)
					->orWhere('e2.event_date IS NULL', null, false)
					->groupEnd();
				break;

			case 2:
				// Viimeisin palautus yli 4 kuukautta sitten.
				$limit_date = date(
					'Y-m-d',
					strtotime($srchDate . ' -4 months')
				);

				$builder->groupStart()
					->where('e2.event_date <=', $limit_date)
					->orWhere('e2.event_date IS NULL', null, false)
					->groupEnd();
				break;

			case 3:
				// Viimeisin palautus yli 6 kuukautta sitten.
				$limit_date = date(
					'Y-m-d',
					strtotime($srchDate . ' -6 months')
				);

				$builder->groupStart()
					->where('e2.event_date <=', $limit_date)
					->orWhere('e2.event_date IS NULL', null, false)
					->groupEnd();
				break;

			case 4:
				// Viimeisin lainaustapahtuma yli 12 kuukautta sitten.
				$limit_date = date(
					'Y-m-d',
					strtotime($srchDate . ' -12 months')
				);

				$builder->groupStart()
					->where('e.event_date <=', $limit_date)
					->orWhere('e.event_date IS NULL', null, false)
					->groupEnd();
				break;

			case 5:
				// Lainaus- ja palautustapahtuma yli 4 kuukautta sitten.
				$limit_date = date(
					'Y-m-d',
					strtotime($srchDate . ' -4 months')
				);

				$builder->where('e.event_date <=', $limit_date);

				$builder->groupStart()
					->where('e2.event_date <=', $limit_date)
					->orWhere('e2.event_date IS NULL', null, false)
					->groupEnd();
				break;

			default:
				// Ei rajausta.
				break;
		}

		// Ei mukaan poistettuja alueita.
		$builder->where('alue_group <>', 99);

		// Alueryhmärajaus.
		if ($code_sel != '0') {
			$builder->like('alue_code', $code_sel);
		}

		// Otetaanko liikealueet mukaan?
		if ($bt_switch == '0') {
			$builder->notLike('alue_code', 'L');
		}

		// Suoritetaan kysely.
		$result = $builder->get()->getRow();

		return $result ? (int) $result->count : 0;
	}

	public function get_borrowing_congs()
	{
		// Haetaan jokaisen alueen viimeisin tapahtuma.
		$latestEvent = $this->db->table('alue_events ee')
			->select('ee.event_alue, ee.event_user, ee.event_date')
			->join(
				'(SELECT event_alue, MAX(event_id) AS max_event_id
				  FROM alue_events
				  GROUP BY event_alue) groupedee',
				'ee.event_alue = groupedee.event_alue
				 AND ee.event_id = groupedee.max_event_id'
			)
			->getCompiledSelect();

		// Muodostetaan varsinainen kysely.
		$builder = $this->db->table('alue');

		$builder->select(
			'person_lastname, COUNT(person_lastname) AS territory_count',
			false
		)
			->join(
				"($latestEvent) e",
				'alue.alue_id = e.event_alue'
			)
			->join(
				'person',
				'e.event_user = person.person_id'
			)
			->where('lainassa', '1')
			->where('person_name', 'srk')
			->groupBy('person_lastname')
			->orderBy('person_lastname', 'ASC');

		$rows = $builder->get()->getResult();

		return [
			'rows' => $rows
		];
	}

	public function get_terr_group_count($code)
	{
		$builder = $this->db->table('alue');

		$builder->select('COUNT(*) AS count', false)
			->where('alue_group <>', 99)
			->like('alue_code', $code);

		$result = $builder->get()->getRow();

		return $result ? (int) $result->count : 0;
	}

	public function get_alue_row($columns, $alue_numero)
	{
		$builder = $this->db->table('alue');

		$builder->select($columns)
			->join(
				$this->latestEventSubquery('e'),
				'alue.alue_id = e.event_alue',
				'left'
			)
			->join(
				'person',
				'e.event_user = person.person_id',
				'left'
			)
			->where('alue_code', $alue_numero);

		return $builder->get()->getRowArray();
	}

	private function latestEventSubquery($alias)
	{
		return "(SELECT ee.event_alue,
					   ee.event_user,
					   ee.event_date AS last_event_date,
					   ee.event_type,
					   ee.visit_method
				FROM alue_events ee
				JOIN (
					SELECT event_alue, MAX(event_id) AS max_event_id
					FROM alue_events
					GROUP BY event_alue
				) grouped
					ON ee.event_alue = grouped.event_alue
					AND ee.event_id = grouped.max_event_id
			   ) {$alias}";
	}

	public function get_terr_id($terr_code)
	{
		$builder = $this->db->table('alue');

		$result = $builder->select('alue_id')
			->where('alue_code', $terr_code)
			->get()
			->getRow();

		return $result ? (int) $result->alue_id : -1;
	}

	public function get_terr_aditional_info($terr_code)
	{
		$builder = $this->db->table('alue');

		$result = $builder->select('alue_location')
			->where('alue_code', $terr_code)
			->get()
			->getRow();

		return $result ? $result->alue_location : -1;
	}

	public function get_latest_territory_row($columns, $terr_nbr)
	{
		$row = $this->get_alue_row($columns, $terr_nbr);

		if (!$row) {
			return null;
		}

		$result = new \stdClass();

		// Suorat kentät
		$result->alue_id = $row['alue_id'] ?? null;
		$result->alue_code = $row['alue_code'] ?? null;
		$result->alue_detail = $row['alue_detail'] ?? null;
		$result->alue_location = $row['alue_location'] ?? null;
		$result->lainassa = $row['lainassa'] ?? null;
		$result->event_id = $row['event_id'] ?? null;

		// Päivämäärät
		$result->alue_lastdate = $row['alue_lastdate'] ?? null;
		$result->event_last_date = $row['last_event_date'] ?? null;
		$result->mark_date = $row['last_event_date'] ?? null;

		// Tapahtumatyypit
		$tmp = $row['event_type'] ?? null;
		$result->return_type = ($tmp == 2 || $tmp == 4) ? $tmp : null;
		$result->mark_type = ($tmp == 1 || $tmp == 3) ? $tmp : null;

		// Käyntitapa
		$result->visit_method = $row['visit_method'] ?? null;

		// Nimi
		$result->name = $this->buildPersonName($row);

		return $result;
	}

	public function updateTerritory($data, $key) 
	{
		return $this->db->table('alue')
			->where('alue_code', $key)
			->update($data);
	}

	private function buildPersonName($row)
	{
		if (!isset($row['lainassa']) || $row['lainassa'] !== "1") {
			return "";
		}

		$first = $row['person_name'] ?? "";
		$last = $row['person_lastname'] ?? "";

		if (session()->get('namePresentation') == "0") {
			return $first . ' ' . $last;
		}

		return $last . ', ' . $first;
	}

	public function get_territory_event_count($alue_id)
	{
		$builder = $this->db->table('alue_events');

		$result = $builder->select('COUNT(*) AS count', false)
			->where('event_alue', $alue_id)
			->get()
			->getRow();

        //Älä ota mukaan alueita, jotka on merkitty poistetuiksi
        $builder->where('alue_group <> 99');

		return $result ? (int) $result->count : 0;
	}
	
	public function get_mysql_version()
	{
		$result = $this->db
			->query("SHOW VARIABLES LIKE 'version'")
			->getRow();

		return $result ? $result->Value : null;
	}
}
