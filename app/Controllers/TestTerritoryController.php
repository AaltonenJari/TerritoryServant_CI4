<?php

namespace App\Controllers;

use App\Models\TerritoryModel;
use App\Libraries\UndoRedoStack;

class TestTerritoryController extends BaseController
{
    public function search()
    {
        $model = new TerritoryModel();

		$fields = [
			'alue.alue_id' => 'alue_id',
			'alue.alue_code AS alue_code' => 'numero',
			'alue.alue_detail' => 'alue_nimi',
			'alue.alue_location' => 'lisätieto',
			'alue.lainassa' => 'lainassa',
			'e2.event_date AS event_last_date_returned' => 'käyty'
		];
        $result = $model->search(
            $fields,
            'alue_code',
            'asc',
            '0',
            '0'
        );

        echo '<h2>TerritoryModel search -testi</h2>';
        echo '<p>Rivejä: ' . $result['num_rows'] . '</p>';

        echo '<pre>';
        print_r(array_slice($result['rows'], 0, 5));
        echo '</pre>';
    }
	
	public function count()
	{
		$model = new TerritoryModel();

		$count = $model->getTerritoryCount(
			'0',
			'0'
		);

		echo 'Alueiden lukumäärä: ' . $count;
	}
	
	public function borrowing()
	{
		$model = new TerritoryModel();

		$result = $model->get_borrowing_congs();

		echo '<h2>Lainassa olevat seurakuntien alueet</h2>';

		echo '<pre>';
		print_r($result);
		echo '</pre>';
	}
	
	public function groupCount()
	{
		$model = new TerritoryModel();

		$count =  $model->get_terr_group_count('A');

		echo 'Alueiden lukumäärä: ' . $count;
	}
	
	public function area()
	{
		$model = new TerritoryModel();

		$result = $model->get_alue_row(
			['alue_id', 'alue_code', 'alue_detail', 'alue_location',
			 'event_user', 'last_event_date', 'event_type', 'visit_method'],
			'A1'
		);

		echo '<pre>';
		print_r($result);
		echo '</pre>';
	}

	public function territoryId()
	{
		$model = new TerritoryModel();

		echo 'Alueen A1 ID: ' . $model->get_terr_id('A1');
		echo '<br>';
		echo 'Tuntemattoman alueen ID: ' . $model->get_terr_id('XYZ');
	}
	
	public function additionalInfo()
	{
		$model = new TerritoryModel();

		echo 'A1: ' . $model->get_terr_aditional_info('A1');
		echo '<br>';
		echo 'XYZ: ' . $model->get_terr_aditional_info('XYZ');
	}
	
	public function eventCount()
	{
		$model = new TerritoryModel();

		echo 'A1 tapahtumia: ' . $model->get_territory_event_count(1);
		echo '<br>';
		echo 'Tuntematon alue: ' . $model->get_territory_event_count(-1);
	}

	public function updateTerritory($data, $old_terr_nbr)
	{
		return $this->db->table('alue')
			->where('alue_code', $old_terr_nbr)
			->update($data);
	}

	public function mysqlVersion()
	{
		$model = new TerritoryModel();

		echo 'MySQL-versio: ' . $model->get_mysql_version();
	}
	
	public function latestEvent()
	{
		$model = new \App\Models\EventModel();

		$result = $model->get_latest_event_data(
			['event_id', 'event_alue', 'event_type', 'visit_method', 'event_date'],
			1,
			0
		);

		echo '<pre>';
		print_r($result);
		echo '</pre>';
	}
	
	public function territoryCodes()
	{
		$model = new \App\Models\EventModel();

		$result = $model->get_terr_codes();

		echo '<pre>';
		print_r($result);
		echo '</pre>';
	}

	public function undoRedoStack()
	{
		$stack = new UndoRedoStack();
		$output = [];

		$check = function ($description, $condition) use (&$output) {
			$output[] = ($condition ? 'OK: ' : 'VIRHE: ') . $description;
		};

		// 1. Tyhjä pino.
		$check('Tyhjä pino: ei Undo-toimintoa', !$stack->can_undo());
		$check('Tyhjä pino: ei Redo-toimintoa', !$stack->can_redo());

		// 2. Lisätään kaksi toimintoa.
		$stack->execute(['id' => 1]);
		$stack->execute(['id' => 2]);

		$check('Kahden toiminnon jälkeen Undo mahdollinen', $stack->can_undo());
		$check('Kahden toiminnon jälkeen Redo ei mahdollinen', !$stack->can_redo());

		// 3. Perutaan molemmat.
		$undo2 = $stack->undo();
		$undo1 = $stack->undo();

		$check('Ensimmäinen Undo palautti toiminnon 2', $undo2['id'] === 2);
		$check('Toinen Undo palautti toiminnon 1', $undo1['id'] === 1);
		$check('Kaikki peruttu: Undo ei mahdollinen', !$stack->can_undo());
		$check('Kaikki peruttu: Redo mahdollinen', $stack->can_redo());

		// 4. Testataan sarjallistaminen istunnon tallennusta jäljitellen.
		$stack = unserialize(serialize($stack));

		$redo1 = $stack->redo();
		$redo2 = $stack->redo();

		$check('Ensimmäinen Redo palautti toiminnon 1', $redo1['id'] === 1);
		$check('Toinen Redo palautti toiminnon 2', $redo2['id'] === 2);
		$check('Kaikki tehty uudelleen: Redo ei mahdollinen', !$stack->can_redo());

		// 5. Perutaan ja lisätään uusi toiminto.
		$stack->undo();
		$stack->execute(['id' => 3]);

		$check('Uuden toiminnon jälkeen Undo mahdollinen', $stack->can_undo());
		$check('Uusi toiminto poisti vanhan Redo-haaran', !$stack->can_redo());

		$newAction = $stack->undo();

		$check('Uusi toiminto voidaan perua', $newAction['id'] === 3);

		$redoNew = $stack->redo();

		$check('Uusi toiminto voidaan tehdä uudelleen', $redoNew['id'] === 3);

		return $this->response
			->setContentType('text/plain')
			->setBody(implode("\n", $output));
	}

}