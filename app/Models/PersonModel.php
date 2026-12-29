<?php

namespace App\Models;

use CodeIgniter\Model;

class PersonModel extends Model
{
    public function search($fields, $sort_by, $sort_order, $group_limit_sel)
    {
        $sort_order = ($sort_order == 'desc') ? 'desc' : 'asc';

        // Sallitut järjestelykentät.
        $sort_columns = [];

        foreach ($fields as $field_name => $field_display) {
            $sort_columns[] = $field_name;
        }        

        $sort_by = in_array($sort_by, $sort_columns)
            ? $sort_by
            : 'person_lastname';

        // Haettavat kentät.
        $fetch_columns = array_keys($fields);

        $builder = $this->db->table('person');

        $builder->select($fetch_columns)
            ->join(
                'alue_group',
                'person.person_group = alue_group.group_id',
                'left'
            )
            ->join(
                '(SELECT event_user, COUNT(*) AS person_count
                  FROM alue_events
                  GROUP BY event_user) ev',
                'ev.event_user = person.person_id',
                'left'
            );

        // Rajaus ryhmätiedon mukaan.
        switch ($group_limit_sel) {
            case "0":
                break;

            case "A":
                $builder->where('person_group !=', 0);
                break;

            case "B":
                $builder->where('person_group !=', 0);
                $builder->where('person_group !=', 5);
                break;

            case "X":
                $builder->where('person_group', 0);
                break;

            default:
                $builder->where('person_group', $group_limit_sel);
                break;
        }

        // Järjestys.
        switch ($sort_by) {
            case "person_id":
                $builder->orderBy($sort_by, $sort_order);
                break;

            case "person_name":
            case "person_lastname":
                $builder->orderBy('person_lastname', $sort_order);
                $builder->orderBy('person_name', $sort_order);
                break;

            case "group":
            case "person_group":
                $builder->orderBy('person_group', $sort_order);
                $builder->orderBy('person_lastname', 'ASC');
                $builder->orderBy('person_name', 'ASC');
                break;

            case "person_leader":
            case "person_show":
            case "person_count":
                $builder->orderBy($sort_by, $sort_order);
                $builder->orderBy('person_lastname', 'ASC');
                $builder->orderBy('person_name', 'ASC');
                break;

            default:
                $builder->orderBy('person_lastname', $sort_order);
                $builder->orderBy('person_name', $sort_order);
                break;
        }

        $rows = $builder->get()->getResult();

        return [
            'rows' => $rows,
            'num_rows' => count($rows)
        ];
    }
	
	public function get_id_by_name($first_name, $last_name)
	{
		$builder = $this->db->table('person');

		$result = $builder->select('person_id')
			->where('person_name', $first_name)
			->where('person_lastname', $last_name)
			->get()
			->getRow();

		return $result ? (int) $result->person_id : -1;
	}
	
	public function row_exists($key_id)
	{
		$builder = $this->db->table('person');

		$result = $builder->select('COUNT(*) AS count', false)
			->where('person_id', $key_id)
			->get()
			->getRow();

		return $result ? (int) $result->count : 0;
	}
	
	public function get_row_by_key($columns, $key_id)
	{
		$builder = $this->db->table('person');

		return $builder->select($columns)
			->where('person_id', $key_id)
			->get()
			->getRowArray();
	}
	
    public function getPersonId($name)
    {
        $person_id = 0;

        if (!empty($name)) {
            $nimet = preg_split("/[, ]+/", $name);

            if (count($nimet) < 2) {
                return 0;
            }

            if (session()->get('namePresentation') == "0") {
                $etunimi = $nimet[0];
                $sukunimi = $nimet[1];
            } else {
                $etunimi = $nimet[1];
                $sukunimi = $nimet[0];
            }

            $person_id = $this->get_id_by_name($etunimi, $sukunimi);

            if ($person_id < 0) {
                $insert_data = [
                    'person_name' => $etunimi,
                    'person_lastname' => $sukunimi,
                    'person_group' => '5',
                    'person_leader' => '0',
                    'person_show' => '1'
                ];

                $this->insertPerson($insert_data);
                $person_id = $this->get_id_by_name($etunimi, $sukunimi);

            } else {
                $columns = ['person_group'];

                $resultrow = $this->get_row_by_key($columns, $person_id);

                if ($resultrow['person_group'] == 0) {
                    $data = ['person_group' => '5'];
                    $this->updatePerson($data, $person_id);
                }
            }
        }

        return $person_id;
    }

	public function insertPerson($data)
	{
		return $this->db->table('person')->insert($data);
	}
	
	public function deletePerson($key_id)
	{
		return $this->db->table('person')
			->where('person_id', $key_id)
			->delete();
	}
	
	public function updatePerson($data, $key)
	{
		return $this->db->table('person')
			->where('person_id', $key)
			->update($data);
	}
}