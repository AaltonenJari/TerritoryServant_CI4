<?php

namespace App\Libraries;

class UndoRedoStack
{
    // UndoRedoStack käyttää Memento-suunnittelumallia.
    private $history;
    private $undoRedoPointer;

    public function __construct()
    {
        $this->history = [];
        $this->undoRedoPointer = -1;
    }

    public function execute($action_data)
    {
        // Poistetaan mahdolliset perutut toiminnot ja lisätään uusi toiminto.
        if ($this->undoRedoPointer == -1) {
            $this->history = [$action_data];
            $this->undoRedoPointer = 0;
        } else {
            $this->history = array_slice(
                $this->history,
                0,
                ($this->undoRedoPointer + 1)
            );

            $this->history[] = $action_data;
            $this->undoRedoPointer++;
        }
    }

    public function undo()
    {
        if ($this->undoRedoPointer >= 0) {
            $action_data = $this->history[$this->undoRedoPointer];
        } else {
            throw new \UnderflowException(
                'There are no operations to undo'
            );
        }

        if ($this->undoRedoPointer <= 0) {
            $this->undoRedoPointer = -1;
        } else {
            $this->undoRedoPointer--;
        }

        return $action_data;
    }

    public function redo()
    {
        if (
            count($this->history) > ($this->undoRedoPointer + 1)
            || (
                count($this->history) > 0
                && $this->undoRedoPointer == -1
            )
        ) {
            $action_data = $this->history[$this->undoRedoPointer + 1];
        } else {
            throw new \UnderflowException(
                'There are no operations to redo'
            );
        }

        if ($this->undoRedoPointer < 0) {
            $this->undoRedoPointer = 0;
        } else {
            $this->undoRedoPointer++;
        }

        return $action_data;
    }

    public function can_undo()
    {
        return $this->undoRedoPointer >= 0;
    }

    public function can_redo()
    {
        return (
            count($this->history) > ($this->undoRedoPointer + 1)
            || (
                count($this->history) > 0
                && $this->undoRedoPointer == -1
            )
        );
    }

    public function showstat()
    {
        echo "Pos = " . $this->undoRedoPointer . " history: ";
        print_r($this->history);
    }
}