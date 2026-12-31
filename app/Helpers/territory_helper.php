<?php

if (! function_exists('formatDate')) {
	function formatDate($date)
	{
		if (empty($date)) {
			return null;
		}

		return (new \DateTime($date))->format('j.n.Y');
	}
	
}

if (! function_exists('redirect_to_event_page')) {
	function redirect_to_event_page($code = 'A', $offset = 0)
	{
		return redirect()->to(
			site_url('eventView/' . $code . '/' . $offset)
		);
	}
}
  
if (! function_exists('redirect_to_territory_page')) {
    function redirect_to_territory_page()
    {
        if (session()->get('sivutunnus') == 1) {
            return redirect()->to(site_url('/'));
        } 
        return redirect()->to(site_url('display?restore=1'));
    }
}

if (! function_exists('get_default_return_date')) {
	function get_default_return_date()
	{
		$lastDateDefault = new \DateTime('first day of january');
		$lastDateDefault->modify('-4 year');

		return $lastDateDefault->format('Y-m-d');
	}
}

if (! function_exists('loadUndoRedoStack')) {
    function loadUndoRedoStack($stackKey)
    {
        $session = session();
        $stored_stack = $session->get($stackKey);

        if (is_string($stored_stack) && $stored_stack !== '') {
            $stack = @unserialize($stored_stack);

            if ($stack instanceof UndoRedoStack) {
                $this->undoRedoStack = $stack;
                return $this->undoRedoStack;
            }
        }

        $this->undoRedoStack = new UndoRedoStack();

        return $this->undoRedoStack;
    } // loadUndoRedoStack}
}