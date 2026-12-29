<?php

namespace App\Models;

use CodeIgniter\Model;

class SettingsModel extends Model
{
    protected $table = 'settings';
    protected $primaryKey = 'setting_input_id';

    public function tableExists($table)
    {
        return $this->db->tableExists($table);
    }

    public function search($fields, $sort_by, $sort_order)
    {
        $sort_order = ($sort_order === 'desc') ? 'DESC' : 'ASC';

        // Sallitaan vain haettavien kenttien mukaiset järjestyssarakkeet.
        $sort_columns = array_keys($fields);

        $sort_by = in_array($sort_by, $sort_columns, true)
            ? $sort_by
            : 'setting_order_id';

        $builder = $this->db->table('settings');

        $builder->select(array_keys($fields));

        // Järjestys
        switch ($sort_by) {
            case 'setting_order_id':
            case 'setting_admin':
            case 'setting_input_type':
            case 'setting_input_id':
                $builder->orderBy($sort_by, $sort_order);
                break;

            case 'setting_desc':
            case 'setting_value':
            default:
                $builder->orderBy('setting_order_id', 'ASC');
                break;
        }

        return [
            'rows' => $builder->get()->getResult()
        ];
    }

    public function checkInitializeSettings()
    {
        $session = session();

        // Jos asetuksia ei ole alustettu, haetaan asetukset.
        if (empty($session->get('initialized'))) {

            // Haettavat tietokentät.
            $database_fields = [
                'setting_input_id' => 'tunniste',
                'setting_value'    => 'arvo'
            ];

            $sort_by = 'setting_order_id';
            $sort_order = 'asc';

            // Haetaan asetukset tietokannasta tai käytetään oletuksia.
            if ($this->tableExists('settings')) {

                $results = $this->search(
                    $database_fields,
                    $sort_by,
                    $sort_order
                );

                // Asetukset istuntomuuttujiin.
                $this->set_settings($results);

            } else {
                $this->default_settings();
            }

            // Merkitään asetukset alustetuiksi.
            $session_initialized = [
                'eventSaveSwitchOld' => $session->get('eventSaveSwitch'),
                'version'            => 'V2.6',
                'version_date'       => '9.11.2026',
                'author'             => 'Jari Aaltonen',
                'initialized'        => 'K'
            ];

            $session->set($session_initialized);
        }
    }
    public function set_settings($results)
    {
        $settings_data = [];

        foreach ($results['rows'] as $fetched_row) {

            foreach ($fetched_row as $key => $value) {

                switch ($key) {
                    case 'setting_value':
                        $settings_data[$fetched_row->setting_input_id] = $value;
                        break;

                    default:
                        break;
                }
            }
        }

        // Tallennetaan asetukset istuntomuuttujiin.
        session()->set($settings_data);
    }

    public function default_settings()
    {
        // Oletusasetukset
        $settings_data = [
            'congregationName'       => 'Kankaanpää',
            'congregationNumber'     => '38703',

            'namePresentation'       => '1',
            'eventOrder'             => 'DESC',
            'archiveYears'           => '4',
            'btSwitch'               => '0',
            'eventSaveSwitch'        => '1',
            'hideVisitMethodSwitch'  => '1',
            'circuitWeekStart'       => '23.2.2027',
            'circuitWeekEnd'         => '28.2.2027',
            'useTerritoryDetaiTable' => '0',
            'terrCodePresentation'  => 'X999'
        ];

        session()->set($settings_data);
    }

    public function get_settings_offline()
    {
        $settings_rows = [];

        // Seurakunnan nimi
        $setting_row = new \stdClass();
        $setting_row->setting_id = '1';
        $setting_row->setting_order_id = '1';
        $setting_row->setting_input_type = 'adminreadonly';
        $setting_row->setting_input_id = 'congregationName';
        $setting_row->setting_desc = 'Seurakunnan nimi:';
        $setting_row->setting_value = session()->get('congregationName');
        $setting_row->setting_admin = '0';
        $settings_rows[] = $setting_row;

        // Seurakunnan numero
        $setting_row = new \stdClass();
        $setting_row->setting_id = '2';
        $setting_row->setting_order_id = '2';
        $setting_row->setting_input_type = 'adminreadonly';
        $setting_row->setting_input_id = 'congregationNumber';
        $setting_row->setting_desc = 'Seurakunnan numero:';
        $setting_row->setting_value = session()->get('congregationNumber');
        $setting_row->setting_admin = '0';
        $settings_rows[] = $setting_row;

        // Nimen esitysmuoto
        $setting_row = new \stdClass();
        $setting_row->setting_id = '4';
        $setting_row->setting_order_id = '11';
        $setting_row->setting_input_type = 'dropbox';
        $setting_row->setting_input_id = 'namePresentation';
        $setting_row->setting_desc = 'Nimen esitysmuoto:';
        $setting_row->setting_value = session()->get('namePresentation');
        $setting_row->setting_admin = '0';
        $settings_rows[] = $setting_row;

        // Tapahtumamerkintöjen järjestys
        $setting_row = new \stdClass();
        $setting_row->setting_id = '5';
        $setting_row->setting_order_id = '12';
        $setting_row->setting_input_type = 'dropbox';
        $setting_row->setting_input_id = 'eventOrder';
        $setting_row->setting_desc = 'Tapahtumamerkintöjen järjestys:';
        $setting_row->setting_value = session()->get('eventOrder');
        $setting_row->setting_admin = '0';
        $settings_rows[] = $setting_row;

        // Tapahtumamerkinnät ajalta korkeintaan
        $setting_row = new \stdClass();
        $setting_row->setting_id = '6';
        $setting_row->setting_order_id = '13';
        $setting_row->setting_input_type = 'dropbox';
        $setting_row->setting_input_id = 'archiveYears';
        $setting_row->setting_desc = 'Tapahtumamerkinnät ajalta korkeintaan:';
        $setting_row->setting_value = session()->get('archiveYears');
        $setting_row->setting_admin = '0';
        $settings_rows[] = $setting_row;

        // Liikealueiden näyttäminen
        $setting_row = new \stdClass();
        $setting_row->setting_id = '7';
        $setting_row->setting_order_id = '14';
        $setting_row->setting_input_type = 'dropbox';
        $setting_row->setting_input_id = 'btSwitch';
        $setting_row->setting_desc = 'Liikealueiden näyttäminen:';
        $setting_row->setting_value = session()->get('btSwitch');
        $setting_row->setting_admin = '0';
        $settings_rows[] = $setting_row;

        // Tapahtumamerkintöjen tallennustapa
        $setting_row = new \stdClass();
        $setting_row->setting_id = '8';
        $setting_row->setting_order_id = '15';
        $setting_row->setting_input_type = 'dropbox';
        $setting_row->setting_input_id = 'eventSaveSwitch';
        $setting_row->setting_desc = 'Tapahtumamerkintöjen tallennustapa:';
        $setting_row->setting_value = session()->get('eventSaveSwitch');
        $setting_row->setting_admin = '0';
        $settings_rows[] = $setting_row;

        // Piilotetaanko luukutustapahtumat
        $setting_row = new \stdClass();
        $setting_row->setting_id = '9';
        $setting_row->setting_order_id = '16';
        $setting_row->setting_input_type = 'dropbox';
        $setting_row->setting_input_id = 'hideVisitMethodSwitch';
        $setting_row->setting_desc = 'Piilotetaanko luukutustapahtumat:';
        $setting_row->setting_value = session()->get('hideVisitMethodSwitch');
        $setting_row->setting_admin = '0';
        $settings_rows[] = $setting_row;

        // Kierrosviikko alkaa
        $setting_row = new \stdClass();
        $setting_row->setting_id = '10';
        $setting_row->setting_order_id = '20';
        $setting_row->setting_input_type = 'date';
        $setting_row->setting_input_id = 'circuitWeekStart';
        $setting_row->setting_desc = 'Kierrosviikko alkaa:';
        $setting_row->setting_value = session()->get('circuitWeekStart');
        $setting_row->setting_admin = '0';
        $settings_rows[] = $setting_row;

        // Kierrosviikko päättyy
        $setting_row = new \stdClass();
        $setting_row->setting_id = '11';
        $setting_row->setting_order_id = '21';
        $setting_row->setting_input_type = 'datereadonly';
        $setting_row->setting_input_id = 'circuitWeekEnd';
        $setting_row->setting_desc = 'Kierrosviikko päättyy:';
        $setting_row->setting_value = session()->get('circuitWeekEnd');
        $setting_row->setting_admin = '0';
        $settings_rows[] = $setting_row;

        return ['rows' => $settings_rows];
    }
}
