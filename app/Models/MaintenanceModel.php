<?php

namespace App\Models;

use CodeIgniter\Model;

class MaintenanceModel extends Model
{
    public function search($fields, $sort_by, $sort_order, $code_sel)
    {
        $sort_order = ($sort_order == 'desc') ? 'desc' : 'asc';
        
        $sort_columns = array();
        foreach ($fields as $field_name => $field_display) {
            $sort_columns[] = $field_name;
        }
        $sort_by = (in_array($sort_by, $sort_columns)) ? $sort_by : 'alue_code';
        
        $fetch_columns = array();
        foreach ($fields as $field_name => $field_display) {
            $fetch_columns[] = $field_name;
        }
        
        $builder = $this->db->table('alue');
        // Results query
        $builder->select($fetch_columns)
                ->join('(SELECT event_alue, count(*) AS event_count FROM alue_events GROUP BY event_alue) ev', 'ev.event_alue = alue.alue_id','left');
        
        // Onko rajattu alueryhmän mukaan?
        if ($code_sel != '0') {
            $builder->like('alue_code', $code_sel);
        }
        
        //Järjestys
        switch ($sort_by) {
            case "alue_code":
                $builder->orderBy("SUBSTR(alue_code FROM 1 FOR 1)", $sort_order);
                $builder->orderBy("CAST(SUBSTR(alue_code FROM 2) AS UNSIGNED)", $sort_order);
                break;
                
            case "alue_detail":
            case "alue_location":
            case "alue_taloudet":
            case "event_count":
                $builder->orderBy($sort_by, $sort_order);
                $builder->orderBy("SUBSTR(alue_code FROM 1 FOR 1)", "ASC");
                $builder->orderBy("CAST(SUBSTR(alue_code FROM 2) AS UNSIGNED)", "ASC");
                break;
                
            default:
                $builder->orderBy("SUBSTR(alue_code FROM 1 FOR 1)", $sort_order);
                $builder->orderBy("CAST(SUBSTR(alue_code FROM 2) AS UNSIGNED)", $sort_order);
                break;
        } // switch
        
		// Suoritetaan kysely.
		$rows = $builder->get()->getResult();
        
	    return [
			'rows' => $rows,
			'num_rows' => count($rows)
		];
    } // search

    public function get_terr_row_by_code($columns, $terr_nbr)
    {
        // Results query
      	$builder = $this->db->table('alue');

		$builder->select($columns)
                ->where('alue_code', $terr_nbr);
        
        return $builder->get()->getRowArray();
    }

    public function set_terr_status($terr_nbr, $action)
    {
        $group = ($action === 'recover') ? '5' : '99';

        return $this->update_territory(
            ['alue_group' => $group],
            $terr_nbr
        );
    }

    public function update_territory($data, $terr_nbr)
    {
        return $this->db->table('alue')
            ->where('alue_code', $terr_nbr)
            ->update($data);
    }

    public function delete_territory($terr_nbr) 
    {
        return $this->db->table('alue')
            ->where('alue_code', $terr_nbr)
            ->delete();
    }

    public function insert_territory($data) {
        return $this->db->table('alue')->insert($data);
    }

    public function get_first_vacant_number($terr_group_code)
    {
        // Oletetaan ensin, että ryhmän ensimmäinen numero on vapaa.
        $terr_nbr = $terr_group_code . '1';

        // Tarkistetaan, löytyykö ensimmäinen numero jo tietokannasta.
        $exists = $this->db->table('alue')
            ->where('alue_code', $terr_nbr)
            ->countAllResults();

        if ($exists == 0) {
            return $terr_nbr;
        }

        // Etsitään ensimmäinen vapaa numero.
        $builder = $this->db->table('alue p');

        $builder->select(
            "CONCAT(
                SUBSTR(p.alue_code, 1, 1),
                CAST(SUBSTR(p.alue_code, 2) AS UNSIGNED) + 1
            ) AS top",
            false
        );

        $builder->join(
            'alue alt',
            "CAST(SUBSTR(alt.alue_code, 2) AS UNSIGNED) =
            CAST(SUBSTR(p.alue_code, 2) AS UNSIGNED) + 1
            AND SUBSTR(alt.alue_code, 1, 1) =
            SUBSTR(p.alue_code, 1, 1)",
            'left',
            false
        );

        $builder->where('alt.alue_code', null);

        $builder->where(
            "SUBSTR(p.alue_code, 1, 1) = " .
            $this->db->escape($terr_group_code),
            null,
            false
        );

        $builder->orderBy(
            "CAST(SUBSTR(p.alue_code, 2) AS UNSIGNED)",
            'ASC',
            false
        );

        $builder->limit(1);

        $result = $builder->get()->getRowArray();

        return $result['top'];
    } // get_first_vacant_number

    public function territory_exists($terr_nbr)
    {
        return $this->db->table('alue')
            ->where('alue_code', $terr_nbr)
            ->countAllResults() > 0;
    } // territory_exists
}
        
