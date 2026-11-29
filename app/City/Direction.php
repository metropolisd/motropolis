<?php

namespace App\City;

enum Direction: string
{
    case Up = 'up';
    case Down = 'down';
    case Left = 'left';
    case Right = 'right';

    /**
     * @return array{int, int} [row delta, column delta]
     */
    public function delta(): array
    {
        return match ($this) {
            self::Up => [-1, 0],
            self::Down => [1, 0],
            self::Left => [0, -1],
            self::Right => [0, 1],
        };
    }
}
