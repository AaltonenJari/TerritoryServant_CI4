<?php

namespace App\Models;

use CodeIgniter\Model;

class GroupModel extends Model
{
    public function search($fields, $sort_by, $sort_order)
    {
        $sort_order = ($sort_order == 'desc') ? 'desc' : 'asc';

        // Sallitut järjestelykentät.
        $sort_columns = array_keys($fields);
        $sort_by = in_array($sort_by, $sort_columns) ? $sort_by : 'group_id';

        // Haettavat kentät.
        $fetch_columns = array_keys($fields);

        $builder = $this->db->table('alue_group');
        $builder->select($fetch_columns)
            ->join('(SELECT person_group, count(*) AS person_count 
                     FROM person 
                     GROUP BY person_group) pp', 
                   'pp.person_group = alue_group.group_id',
                   'left'
            );


        //Järjestys
        switch ($sort_by) {
            case "group_id":
                $builder->orderBy($sort_by, $sort_order);
                break;
            
            case "group_name":
            case "group_events":
            case "person_count":
                $builder->orderBy($sort_by, $sort_order);
                $builder->orderBy('group_id', $sort_order);
                break;
                
            default:
                $builder->orderBy('group_id', $sort_order);
                break;
        } // switch


        // Suoritetaan kysely.
        $rows = $builder->get()->getResult();

        return [
            'rows' => $rows,
            'num_rows' => count($rows)
        ];

    } // search
}