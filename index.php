<?php

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function selectedAttr($current, $value) {
    return $current === $value ? ' selected' : '';
}

function normalizeNumber($value) {
    $value = trim((string)$value);
    $value = str_replace(' ', '', $value);
    $value = str_replace(',', '.', $value);

    if ($value === '' || !is_numeric($value)) {
        return null;
    }

    return (float)$value;
}

function formatNumber($value) {
    return number_format((float)$value, 2, ',', ' ');
}

function generateRandomValue() {
    return number_format(mt_rand(0, 10000) / 100, 2, '.', '');
}

function generateInitialValues($prevA = null, $prevB = null, $prevC = null) {
    do {
        $a = generateRandomValue();
        $b = generateRandomValue();
        $c = generateRandomValue();
    } while (
        $prevA !== null &&
        $prevB !== null &&
        $prevC !== null &&
        $a === (string)$prevA &&
        $b === (string)$prevB &&
        $c === (string)$prevC
    );

    return array($a, $b, $c);
}

function getTaskLabel($task) {
    switch ($task) {
        case 'triangle_area':
            return 'Площадь треугольника';
        case 'triangle_perimeter':
            return 'Периметр треугольника';
        case 'parallelepiped_volume':
            return 'Объём параллелепипеда';
        case 'arithmetic_mean':
            return 'Среднее арифметическое';
        case 'sum':
            return 'Сумма чисел';
        case 'max_min_diff':
            return 'Разность наибольшего и наименьшего';
        default:
            return 'Среднее арифметическое';
    }
}

function computeTask($task, $a, $b, $c) {
    switch ($task) {
        case 'triangle_area':
            return round($a * $b / 2, 2);

        case 'triangle_perimeter':
            return round($a + $b + $c, 2);

        case 'parallelepiped_volume':
            return round($a * $b * $c, 2);

        case 'sum':
            return round($a + $b + $c, 2);

        case 'max_min_diff':
            return round(max($a, $b, $c) - min($a, $b, $c), 2);

        case 'arithmetic_mean':
        default:
            return round(($a + $b + $c) / 3, 2);
    }
}

function buildRepeatLink($fio, $group, $task, $viewMode, $a, $b, $c) {
    $params = array(
        'FIO' => $fio,
        'GROUP' => $group,
        'TASK' => $task,
        'VIEW_MODE' => $viewMode,
        'prevA' => $a,
        'prevB' => $b,
        'prevC' => $c
    );

    return '?' . http_build_query($params);
}

$selectedViewMode = $_POST['VIEW_MODE'] ?? ($_GET['VIEW_MODE'] ?? 'browser');
if (!in_array($selectedViewMode, array('browser', 'print'), true)) {
    $selectedViewMode = 'browser';
}

$selectedTask = $_POST['TASK'] ?? ($_GET['TASK'] ?? 'arithmetic_mean');
$allowedTasks = array(
    'triangle_area',
    'triangle_perimeter',
    'parallelepiped_volume',
    'arithmetic_mean',
    'sum',
    'max_min_diff'
);
if (!in_array($selectedTask, $allowedTasks, true)) {
    $selectedTask = 'arithmetic_mean';
}


$formSubmitted = isset($_POST['A'], $_POST['B'], $_POST['C'], $_POST['ANSWER'], $_POST['FIO'], $_POST['GROUP']);


$prefillFio = $_GET['FIO'] ?? '';
$prefillGroup = $_GET['GROUP'] ?? '';

$prevA = $_GET['prevA'] ?? null;
$prevB = $_GET['prevB'] ?? null;
$prevC = $_GET['prevC'] ?? null;

list($defaultA, $defaultB, $defaultC) = generateInitialValues($prevA, $prevB, $prevC);

// -----------------------------
// Обработка формы
// -----------------------------
if ($formSubmitted) {
    $fio = trim((string)$_POST['FIO']);
    $group = trim((string)$_POST['GROUP']);
    $about = trim((string)($_POST['ABOUT'] ?? ''));
    $task = $_POST['TASK'] ?? 'arithmetic_mean';
    $viewMode = $_POST['VIEW_MODE'] ?? 'browser';

    if (!in_array($task, $allowedTasks, true)) {
        $task = 'arithmetic_mean';
    }

    if (!in_array($viewMode, array('browser', 'print'), true)) {
        $viewMode = 'browser';
    }

    $aRaw = $_POST['A'];
    $bRaw = $_POST['B'];
    $cRaw = $_POST['C'];
    $answerRaw = trim((string)$_POST['ANSWER']);
    $email = trim((string)($_POST['MAIL'] ?? ''));
    $sendMail = isset($_POST['send_mail']);

    $a = normalizeNumber($aRaw);
    $b = normalizeNumber($bRaw);
    $c = normalizeNumber($cRaw);
    $userAnswer = normalizeNumber($answerRaw);

    if ($a === null) $a = 0.0;
    if ($b === null) $b = 0.0;
    if ($c === null) $c = 0.0;

    $computed = computeTask($task, $a, $b, $c);

    if ($answerRaw === '') {
        $answerDisplay = 'Задача самостоятельно решена не была';
        $passed = false;
    } else {
        if ($userAnswer === null) {
            $answerDisplay = h($answerRaw) . ' (не удалось распознать число)';
            $passed = false;
        } else {
            $answerDisplay = formatNumber($userAnswer);
            $passed = (abs(round($userAnswer, 2) - $computed) < 0.00001);
        }
    }

    $taskLabel = getTaskLabel($task);

    $aboutHtml = '';
    if ($about !== '') {
        $aboutHtml = nl2br(h($about));
    }

    $mailMessage = '';
    if ($sendMail) {
        if ($email !== '') {
            $mailMessage = 'Результаты теста были автоматически отправлены на e-mail ' . h($email);
        } else {
            $mailMessage = 'Флажок отправки был установлен, но адрес e-mail не указан';
        }
    }

    $repeatLink = '';
    if ($viewMode === 'browser') {
        $repeatLink = buildRepeatLink($fio, $group, $task, $viewMode, $aRaw, $bRaw, $cRaw);
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ЛР А-6 — Тест математических знаний</title>
    <link rel="stylesheet" href="style.css">
    <script>
        function toggleMailField(checkbox) {
            var row = document.getElementById('mail_row');
            var input = document.getElementById('MAIL');

            if (!row || !input) {
                return;
            }

            if (checkbox.checked) {
                row.style.display = 'table-row';
                input.disabled = false;
            } else {
                row.style.display = 'none';
                input.disabled = true;
                input.value = '';
            }
        }

        function initMailField() {
            var checkbox = document.getElementById('send_mail');
            if (!checkbox) {
                return;
            }
            toggleMailField(checkbox);
        }

        window.addEventListener('DOMContentLoaded', initMailField);
    </script>
</head>
<body class="<?php echo $selectedViewMode === 'print' ? 'mode-print' : 'mode-browser'; ?>">
<div class="page">
    <header class="header">
        <div>
            <h1>Лабораторная работа № А-6</h1>
            <p>Тест математических знаний</p>
        </div>
        <div class="mode-badge">
            <?php echo $selectedViewMode === 'print' ? 'Версия для печати' : 'Версия для просмотра в браузере'; ?>
        </div>
    </header>

    <main class="panel">
        <?php if (!$formSubmitted): ?>
            <form method="post" action="" id="testForm">
                <div class="section">
                    <h2 class="section-title">Данные студента</h2>
                    <table class="form-table">
                        <tr>
                            <td class="label"><label for="FIO">ФИО</label></td>
                            <td class="field"><input type="text" id="FIO" name="FIO" value="<?php echo h($prefillFio); ?>"></td>
                        </tr>
                        <tr>
                            <td class="label"><label for="GROUP">Номер группы</label></td>
                            <td class="field"><input type="text" id="GROUP" name="GROUP" value="<?php echo h($prefillGroup); ?>"></td>
                        </tr>
                        <tr>
                            <td class="label"><label for="ABOUT">Немного о себе</label></td>
                            <td class="field"><textarea id="ABOUT" name="ABOUT"></textarea></td>
                        </tr>
                    </table>
                </div>

                <div class="section">
                    <h2 class="section-title">Математическая задача</h2>
                    <table class="form-table">
                        <tr>
                            <td class="label"><label for="A">Значение A</label></td>
                            <td class="field"><input type="text" id="A" name="A" value="<?php echo h($defaultA); ?>"></td>
                        </tr>
                        <tr>
                            <td class="label"><label for="B">Значение B</label></td>
                            <td class="field"><input type="text" id="B" name="B" value="<?php echo h($defaultB); ?>"></td>
                        </tr>
                        <tr>
                            <td class="label"><label for="C">Значение C</label></td>
                            <td class="field"><input type="text" id="C" name="C" value="<?php echo h($defaultC); ?>"></td>
                        </tr>
                        <tr>
                            <td class="label"><label for="ANSWER">Ваш ответ</label></td>
                            <td class="field"><input type="text" id="ANSWER" name="ANSWER" value=""></td>
                        </tr>
                        <tr>
                            <td class="label"><label for="TASK">Тип задачи</label></td>
                            <td class="field">
                                <select id="TASK" name="TASK">
                                    <option value="triangle_area"<?php echo selectedAttr($selectedTask, 'triangle_area'); ?>>Площадь треугольника</option>
                                    <option value="triangle_perimeter"<?php echo selectedAttr($selectedTask, 'triangle_perimeter'); ?>>Периметр треугольника</option>
                                    <option value="parallelepiped_volume"<?php echo selectedAttr($selectedTask, 'parallelepiped_volume'); ?>>Объём параллелепипеда</option>
                                    <option value="arithmetic_mean"<?php echo selectedAttr($selectedTask, 'arithmetic_mean'); ?>>Среднее арифметическое</option>
                                    <option value="sum"<?php echo selectedAttr($selectedTask, 'sum'); ?>>Сумма чисел</option>
                                    <option value="max_min_diff"<?php echo selectedAttr($selectedTask, 'max_min_diff'); ?>>Разность наибольшего и наименьшего</option>
                                </select>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="section">
                    <h2 class="section-title">Дополнительно</h2>
                    <table class="form-table">
                        <tr>
                            <td class="label">Отправить результат теста по e-mail</td>
                            <td class="field">
                                <label class="check-wrap">
                                    <input type="checkbox" id="send_mail" name="send_mail" value="1" onclick="toggleMailField(this)">
                                    <span>Да</span>
                                </label>
                            </td>
                        </tr>
                        <tr id="mail_row" style="display:none;">
                            <td class="label"><label for="MAIL">Ваш e-mail</label></td>
                            <td class="field"><input type="text" id="MAIL" name="MAIL" value=""></td>
                        </tr>
                        <tr>
                            <td class="label"><label for="VIEW_MODE">Версия</label></td>
                            <td class="field">
                                <select id="VIEW_MODE" name="VIEW_MODE">
                                    <option value="browser"<?php echo selectedAttr($selectedViewMode, 'browser'); ?>>Версия для просмотра в браузере</option>
                                    <option value="print"<?php echo selectedAttr($selectedViewMode, 'print'); ?>>Версия для печати</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td class="label"></td>
                            <td class="field">
                                <a href="#" class="submit-link" onclick="document.getElementById('testForm').submit(); return false;">Проверить</a>
                            </td>
                        </tr>
                    </table>
                    <p class="small-note">Числа A, B и C можно вводить как целые значения или десятичные дроби с точкой либо запятой.</p>
                </div>
            </form>
        <?php else: ?>
            <div class="section">
                <h2 class="section-title">Отчёт по тесту</h2>

                <table class="report-table">
                    <tr>
                        <td>ФИО студента</td>
                        <td><?php echo h($fio); ?></td>
                    </tr>
                    <tr>
                        <td>Номер группы</td>
                        <td><?php echo h($group); ?></td>
                    </tr>
                    <tr>
                        <td>Сведения о студенте</td>
                        <td><?php echo $aboutHtml !== '' ? $aboutHtml : 'не указаны'; ?></td>
                    </tr>
                    <tr>
                        <td>Тип задачи</td>
                        <td><?php echo h($taskLabel); ?></td>
                    </tr>
                    <tr>
                        <td>Входные данные</td>
                        <td>
                            A = <?php echo h($aRaw); ?>,
                            B = <?php echo h($bRaw); ?>,
                            C = <?php echo h($cRaw); ?>
                        </td>
                    </tr>
                    <tr>
                        <td>Предполагаемый тестируемым результат</td>
                        <td><?php echo $answerDisplay; ?></td>
                    </tr>
                    <tr>
                        <td>Вычисленный программой результат</td>
                        <td><?php echo formatNumber($computed); ?></td>
                    </tr>
                    <tr>
                        <td>Вывод</td>
                        <td class="<?php echo $passed ? 'ok' : 'bad'; ?>">
                            <?php echo $passed ? 'Тест пройден' : 'Ошибка: тест не пройден'; ?>
                        </td>
                    </tr>
                </table>

                <?php if ($mailMessage !== ''): ?>
                    <div class="mail-note"><?php echo $mailMessage; ?></div>
                <?php endif; ?>

                <?php if ($selectedViewMode === 'browser'): ?>
                    <div class="report-box" style="margin-top:16px;">
                        <a class="repeat-link" href="<?php echo h($repeatLink); ?>">Повторить тест</a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>

    <div class="footer">
        <?php
            $footerTask = $formSubmitted ? $taskLabel : getTaskLabel($selectedTask);
            $footerView = $selectedViewMode === 'print'
                ? 'Версия для печати'
                : 'Версия для просмотра в браузере';

            echo '<div><b>Версия:</b> ' . h($footerView) . '</div>';
            echo '<div><b>Задача:</b> ' . h($footerTask) . '</div>';
            echo '<div><b>Дата и время:</b> ' . date('d.m.Y H:i:s') . '</div>';
        ?>
    </div>
</div>
</body>
</html>