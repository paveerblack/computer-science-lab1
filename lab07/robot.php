<?php

declare(strict_types=1);

require_once __DIR__ . '/maze.php';

/**
 * Направления движения робота:
 * 0 — север (вверх), 1 — восток (вправо), 2 — юг (вниз), 3 — запад (влево).
 */
const ROBOT_DIRECTIONS = [
    [-1, 0],
    [0, 1],
    [1, 0],
    [0, -1],
];

/**
 * Поворот робота на $quarterTurns четвертей оборота (допускаются отрицательные значения).
 */
function turnRobot(int $direction, int $quarterTurns): int
{
    return (($direction + $quarterTurns) % 4 + 4) % 4;
}

/**
 * Проверка, можно ли шагнуть в клетку ($row, $col): сначала границы карты, затем стена.
 *
 * @param list<string> $map
 */
function canStep(array $map, int $row, int $col): bool
{
    if ($row < 0 || $row >= count($map)) {
        return false;
    }
    if ($col < 0 || $col >= strlen($map[$row])) {
        return false;
    }

    return $map[$row][$col] !== '#';
}

/**
 * Проверка достижения цели.
 *
 * @param array{0:int, 1:int} $position
 * @param array{0:int, 1:int} $goal
 */
function atGoal(array $position, array $goal): bool
{
    return $position === $goal;
}

/**
 * Валидация карты и поиск координат старта S и цели G.
 *
 * @param array<mixed> $lines
 * @return array{map: list<string>, start: array{0:int, 1:int}, goal: array{0:int, 1:int}}
 */
function validateAndParseMap(array $lines): array
{
    if ($lines === []) {
        throw new InvalidArgumentException('Ошибка входа: пустая карта.');
    }

    $normalized = array_values($lines);
    if (!is_string($normalized[0]) || $normalized[0] === '') {
        throw new InvalidArgumentException('Ошибка входа: пустая строка карты.');
    }

    $width = strlen($normalized[0]);
    $starts = [];
    $goals = [];

    foreach ($normalized as $row => $line) {
        if (!is_string($line)) {
            throw new InvalidArgumentException('Ошибка входа: строка карты должна быть строкой.');
        }
        if (strlen($line) !== $width) {
            throw new InvalidArgumentException('Ошибка входа: разные длины строк карты.');
        }
        if (preg_match('/[^#.SG]/', $line) === 1) {
            throw new InvalidArgumentException('Ошибка входа: обнаружен недопустимый символ (допустимы #, ., S, G).');
        }

        for ($col = 0; $col < $width; $col++) {
            if ($line[$col] === 'S') {
                $starts[] = [$row, $col];
            } elseif ($line[$col] === 'G') {
                $goals[] = [$row, $col];
            }
        }
    }

    if (count($starts) !== 1) {
        throw new InvalidArgumentException('Ошибка входа: на карте должен быть ровно один старт S.');
    }
    if (count($goals) !== 1) {
        throw new InvalidArgumentException('Ошибка входа: на карте должна быть ровно одна цель G.');
    }

    return [
        'map' => $normalized,
        'start' => $starts[0],
        'goal' => $goals[0],
    ];
}

/**
 * Контроллер робота по правилу правой руки.
 * Начинает в S, смотрит на восток (direction = 1).
 * Порядок проверки направлений: направо (+1), прямо (0), налево (-1), назад (+2).
 *
 * @param array<mixed> $lines
 * @return array{status: string, path: list<array{0:int, 1:int}>, moves: int, checks: int}
 */
function runRightHand(array $lines, int $startDirection = 1): array
{
    if ($startDirection < 0 || $startDirection > 3) {
        throw new InvalidArgumentException('Ошибка входа: начальное направление должно быть в диапазоне 0..3.');
    }

    $parsed = validateAndParseMap($lines);
    $map = $parsed['map'];
    $pos = $parsed['start'];
    $goal = $parsed['goal'];
    $dir = $startDirection;

    $path = [$pos];
    $visitedStates = [];
    $checks = 0;

    while (true) {
        if (atGoal($pos, $goal)) {
            return [
                'status' => 'found',
                'path' => $path,
                'moves' => count($path) - 1,
                'checks' => $checks,
            ];
        }

        $stateKey = $pos[0] . ',' . $pos[1] . ',' . $dir;
        if (isset($visitedStates[$stateKey])) {
            return [
                'status' => 'cycle',
                'path' => $path,
                'moves' => count($path) - 1,
                'checks' => $checks,
            ];
        }
        $visitedStates[$stateKey] = true;

        $moved = false;
        foreach ([1, 0, -1, 2] as $quarterTurn) {
            $nextDir = turnRobot($dir, $quarterTurn);
            $nextRow = $pos[0] + ROBOT_DIRECTIONS[$nextDir][0];
            $nextCol = $pos[1] + ROBOT_DIRECTIONS[$nextDir][1];
            $checks++;

            if (canStep($map, $nextRow, $nextCol)) {
                $dir = $nextDir;
                $pos = [$nextRow, $nextCol];
                $path[] = $pos;
                $moved = true;
                break;
            }
        }

        if (!$moved) {
            return [
                'status' => 'trapped',
                'path' => $path,
                'moves' => count($path) - 1,
                'checks' => $checks,
            ];
        }
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $validCases = [
        'A_corridor' => ['#######', '#S...G#', '#######'],
        'B_dead_end' => ['#######', '#S#..G#', '#.#.#.#', '#...#.#', '#######'],
        'C_no_path' => ['#####', '#S#G#', '#####'],
        'D_open_room' => ['#######', '#S....#', '#.....#', '#..G..#', '#.....#', '#.....#', '#######'],
        'E_boundary' => ['S.G'],
        'Variant3_course' => ['########', '#S..#G.#', '#...#..#', '#...#..#', '########'],
        'Variant3_fork_github' => [
            '#########',
            '#.....#.#',
            '#.#S..#.#',
            '##...#.G#',
            '#.....#.#',
            '#...#...#',
            '##.#.##.#',
            '#########',
        ],
    ];

    echo "=== Проверка карт A–E и индивидуального варианта 3 ===\n";
    foreach ($validCases as $name => $lines) {
        $rh = runRightHand($lines);
        $bfsRes = bfs(parseMaze($lines));
        echo json_encode(
            [
                'case' => $name,
                'right_hand' => [
                    'status' => $rh['status'],
                    'moves' => $rh['moves'],
                    'checks' => $rh['checks'],
                ],
                'bfs' => [
                    'status' => $bfsRes['status'],
                    'moves' => $bfsRes['moves'],
                    'checks' => $bfsRes['checks'],
                ],
            ],
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ) . PHP_EOL;
    }

    echo "\n=== Проверка некорректных входов (пункт F) ===\n";
    $invalidCases = [
        'empty' => [],
        'ragged_rows' => ['SG', '...'],
        'missing_goal' => ['#S.#'],
        'two_starts' => ['#SSG#'],
        'unknown_char' => ['#S?G#'],
    ];

    foreach ($invalidCases as $name => $badMap) {
        try {
            runRightHand($badMap);
            echo "{$name}: UNEXPECTED SUCCESS\n";
        } catch (InvalidArgumentException $e) {
            echo "{$name}: OK -> {$e->getMessage()}\n";
        }
    }
}
