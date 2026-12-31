<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'TerritoryController::index');

// CI4:n uusi reitti
$routes->get('display', 'TerritoryController::display');

// Vanhan CI3-osoitteen yhteensopivuusreitti
// $routes->get('territory_controller/display', 'TerritoryController::display');

$routes->match(['get', 'post'], 'update', 'TerritoryMarkupController::update');
$routes->post('territory-mark/check', 'TerritoryMarkupController::check_territory');

// Historia normaalista aluenäkymästä
$routes->get('history/(:segment)', 'HistoryController::territory_history/$1');
$routes->post('history/(:segment)', 'HistoryController::check_history/$1');
// Historia tapahtumanäkymästä
$routes->get('history/(:segment)/(:segment)', 'HistoryController::territory_history/$1/$2');
$routes->post('history/(:segment)/(:segment)', 'HistoryController::check_history/$1/$2');


$routes->get('markExhort', 'TerritoryController::display_mark_exhort');
$routes->get('returnExhort', 'TerritoryController::display_return_exhort');
$routes->get('circuitReport', 'TerritoryController::circuit_report');
$routes->get('statistics', 'TerritoryController::display_statistics');
$routes->get('pieChart', 'TerritoryController::display_pie_chart');
$routes->get('circuit_week_start/(:segment)', 'TerritoryController::circuit_week_start/$1');

$routes->get('eventView', 'EventController::display');
$routes->get('eventView/(:segment)/(:segment)', 'EventController::display/$1/$2');
$routes->get('bookkeepingView', 'EventController::display_bookkeeping');
$routes->get('deleteEvents', 'EventController::event_delete_view');

// Tapahtumien poisto
$routes->post('eventView/check_delete_options', 'EventController::check_delete_options');
$routes->get('eventView/confirm_delete/(:segment)/(:segment)/(:segment)', 'EventController::confirm_delete/$1/$2/$3');
$routes->post('eventView/event_delete_confirm_options/(:segment)/(:segment)/(:segment)', 'EventController::event_delete_confirm_options/$1/$2/$3');

//Ylläpito
$routes->get('maintenance', 'MaintenanceController::display');
$routes->get('update_status', 'MaintenanceController::update_status');
$routes->post(
    'check_update/(:segment)/(:any)',
    'MaintenanceController::check_update/$1/$2'
);
$routes->get('delete_territory', 'MaintenanceController::delete');
$routes->post('check_insert', 'MaintenanceController::check_insert');

//Henkilöt
$routes->get('persons', 'PersonController::display');
$routes->post(
    'check_person_update',
    'PersonController::check_update'
);
$routes->get('delete_person', 'PersonController::delete');
$routes->post('check_person_insert', 'PersonController::check_insert');

//Ryhmät
$routes->get('groups', 'GroupController::display');
$routes->post(
    'check_group_update',
    'GroupController::check_update'
);
$routes->get('delete_group', 'GroupController::delete');
$routes->post('check_group_insert', 'GroupController::check_insert');


$routes->get('database-test', 'DatabaseTest::index');
$routes->get('test-territory-search', 'TestTerritoryController::search');
$routes->get('test-territory-search/count', 'TestTerritoryController::count');
$routes->get('test-territory-search/borrowing', 'TestTerritoryController::borrowing');
$routes->get('test-territory-search/groupCount', 'TestTerritoryController::groupCount');
$routes->get('test-territory-search/groupCount', 'TestTerritoryController::groupCount');
$routes->get('test-territory-search/area', 'TestTerritoryController::area');
$routes->get('test-territory-search/territory-id', 'TestTerritoryController::territoryId');
$routes->get('test-territory-search/additionalInfo', 'TestTerritoryController::additionalInfo');
$routes->get('test-territory-search/event-count', 'TestTerritoryController::eventCount');
$routes->get(
    'test-territory-search/mysql-version',
    'TestTerritoryController::mysqlVersion'
);

$routes->get('test-territory-search/latest-event', 'TestTerritoryController::latestEvent');
$routes->get('test-territory-search/territory-codes', 'TestTerritoryController::territoryCodes');
$routes->get(
    'test-undo-redo-stack',
    'TestTerritoryController::undoRedoStack'
);
$routes->get('test-territory-history', 'TerritoryController::testHistory');
