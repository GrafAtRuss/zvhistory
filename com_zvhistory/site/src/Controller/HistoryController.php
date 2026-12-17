<?php

namespace GrafAtRuss\Component\Zvhistory\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;

class HistoryController extends BaseController
{
    public function pull(): void
    {
        $this->guard();
        $vkid = $this->vkid((string) $this->input->getString('vkid', ''));
        $this->send(['ok' => true, 'vkid' => $vkid, 'taste' => $this->load($vkid)]);
    }

    public function push(): void
    {
        $this->guard();
        $data = $this->payload();
        $vkid = $this->vkid((string) ($data['vkid'] ?? $this->input->getString('vkid', '')));
        $incoming = $this->taste(is_array($data['taste'] ?? null) ? $data['taste'] : $data);
        $merged = $this->merge($this->load($vkid), $incoming);
        $this->store($vkid, $merged);
        $this->send(['ok' => true, 'vkid' => $vkid, 'taste' => $merged]);
    }

    private function guard(): void
    {
        $this->app->allowCache(false);
        $params = ComponentHelper::getParams('com_zvhistory');

        if (!(int) $params->get('api_enabled', 1)) {
            $this->send(['ok' => false, 'error' => 'disabled'], 403);
        }

        $expected = (string) $params->get('api_key', '');

        if ($expected === '') {
            $expected = 'c4e8a1b09f6d2745ab31e0c87d5f2a64';
        }

        $given = trim((string) $this->input->get('key', '', 'raw'));

        if ($given === '') {
            $given = trim((string) $this->input->post->get('key', '', 'raw'));
        }

        if ($given === '') {
            $given = trim((string) $this->input->server->getString('HTTP_X_ZVHISTORY_KEY', ''));
        }

        if ($expected === '' || $given === '' || !hash_equals($expected, $given)) {
            $this->send(['ok' => false, 'error' => 'forbidden'], 403);
        }
    }

    private function vkid(string $value): int
    {
        if (!preg_match('/^[1-9][0-9]{0,15}$/', $value)) {
            $this->send(['ok' => false, 'error' => 'vkid'], 400);
        }

        return (int) $value;
    }

    private function taste(array $raw): array
    {
        $tags = $this->scores($raw['tags'] ?? []);
        $authors = $this->scores($raw['authors'] ?? []);
        $finished = [];

        foreach ((array) ($raw['finished'] ?? []) as $id) {
            $id = (string) $id;

            if (!preg_match('/^[A-Za-z0-9:_\\-]{3,80}$/', $id)) {
                continue;
            }

            if (!in_array($id, $finished, true)) {
                $finished[] = $id;
            }

            if (count($finished) >= 40) {
                break;
            }
        }

        $progress = $this->progress($raw['progress'] ?? []);

        foreach ($finished as $id) {
            unset($progress[$id]);
        }

        return ['tags' => $tags, 'authors' => $authors, 'finished' => $finished, 'progress' => $progress];
    }

    private function payload(): array
    {
        $raw = file_get_contents('php://input') ?: '';
        $data = json_decode($raw, true);

        if (is_array($data) && $data !== []) {
            return $data;
        }

        $posted = (string) $this->input->post->get('taste', '', 'raw');

        if ($posted !== '') {
            $taste = json_decode($posted, true);
            $vk = trim((string) $this->input->post->get('vkid', '', 'raw'));

            if ($vk === '') {
                $vk = trim((string) $this->input->get('vkid', '', 'raw'));
            }

            return [
                'vkid' => $vk,
                'taste' => is_array($taste) ? $taste : [],
            ];
        }

        try {
            $json = $this->input->json;

            if ($json instanceof \Joomla\Input\Input) {
                $nested = $json->get('taste', null, 'raw');

                if (is_array($nested) || (is_string($nested) && $nested !== '')) {
                    $taste = is_array($nested) ? $nested : json_decode($nested, true);

                    return [
                        'vkid' => (string) ($json->get('vkid', $this->input->getString('vkid', ''), 'raw') ?? ''),
                        'taste' => is_array($taste) ? $taste : [],
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        return is_array($data) ? $data : [];
    }

    private function progress($raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $rows = [];

        foreach ($raw as $id => $row) {
            $id = (string) $id;

            if (!preg_match('/^[A-Za-z0-9:_\\-]{3,80}$/', $id) || !is_array($row)) {
                continue;
            }

            $t = max(0, (int) ($row['t'] ?? 0));
            $d = max(0, min(43200, (int) ($row['d'] ?? 0)));
            $at = max(0, (int) ($row['at'] ?? 0));
            $title = mb_substr(trim((string) ($row['title'] ?? '')), 0, 120);
            $source = mb_substr(trim((string) ($row['source'] ?? '')), 0, 24);
            $thumb = trim((string) ($row['thumb'] ?? ''));

            if (!preg_match('#^https://#', $thumb) || strlen($thumb) > 400) {
                $thumb = '';
            }

            if ($t < 1 || $t > 43200) {
                continue;
            }

            $rows[] = ['id' => $id, 't' => $t, 'd' => $d, 'at' => $at, 'title' => $title, 'source' => $source, 'thumb' => $thumb];
        }

        usort($rows, static function (array $a, array $b): int {
            return $b['at'] <=> $a['at'];
        });

        $out = [];

        foreach (array_slice($rows, 0, 40) as $row) {
            $item = ['t' => $row['t'], 'd' => $row['d'], 'at' => $row['at']];

            if ($row['title'] !== '') {
                $item['title'] = $row['title'];
            }

            if ($row['source'] !== '') {
                $item['source'] = $row['source'];
            }

            if ($row['thumb'] !== '') {
                $item['thumb'] = $row['thumb'];
            }

            $out[$row['id']] = $item;
        }

        return $out;
    }

    private function scores($raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $out = [];

        foreach ($raw as $key => $value) {
            $key = mb_substr(trim((string) $key), 0, 40);

            if ($key === '') {
                continue;
            }

            $score = max(-8, min(12, (int) $value));

            if ($score !== 0) {
                $out[$key] = $score;
            }

            if (count($out) >= 40) {
                break;
            }
        }

        return $out;
    }

    private function merge(array $old, array $fresh): array
    {
        $finished = [];

        foreach (array_merge($fresh['finished'], $old['finished']) as $id) {
            if (!in_array($id, $finished, true)) {
                $finished[] = $id;
            }

            if (count($finished) >= 40) {
                break;
            }
        }

        $progress = $this->mergeProgress($old['progress'] ?? [], $fresh['progress'] ?? []);

        foreach ($finished as $id) {
            unset($progress[$id]);
        }

        return [
            'tags' => $this->mergeScores($old['tags'], $fresh['tags']),
            'authors' => $this->mergeScores($old['authors'], $fresh['authors']),
            'finished' => $finished,
            'progress' => $progress,
        ];
    }

    private function mergeProgress(array $old, array $fresh): array
    {
        $out = $old;

        foreach ($fresh as $id => $row) {
            $current = $out[$id] ?? null;

            if (!is_array($current) || (int) ($row['at'] ?? 0) >= (int) ($current['at'] ?? 0)) {
                if (is_array($current)) {
                    foreach (['title', 'source', 'thumb'] as $key) {
                        if (($row[$key] ?? '') === '' && ($current[$key] ?? '') !== '') {
                            $row[$key] = $current[$key];
                        }
                    }
                }

                $out[$id] = $row;
            }
        }

        return $this->progress($out);
    }

    private function mergeScores(array $old, array $fresh): array
    {
        $out = $old;

        foreach ($fresh as $key => $value) {
            $current = (int) ($out[$key] ?? 0);

            if ($current === 0) {
                $out[$key] = $value;
            } elseif (($current >= 0 && $value >= 0) || ($current <= 0 && $value <= 0)) {
                $out[$key] = abs($value) > abs($current) ? $value : $current;
            } else {
                $out[$key] = max(-8, min(12, $current + $value));
            }

            if ((int) $out[$key] === 0) {
                unset($out[$key]);
            }
        }

        return $out;
    }

    private function load(int $vkid): array
    {
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('taste'))
            ->from($db->quoteName('#__zvhistory'))
            ->where($db->quoteName('vkid') . ' = ' . $vkid);
        $raw = (string) $db->setQuery($query)->loadResult();
        $data = json_decode($raw, true);

        return $this->taste(is_array($data) ? $data : []);
    }

    private function store(int $vkid, array $taste): void
    {
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $json = json_encode($taste, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $now = Factory::getDate()->toSql();
        $sql = 'INSERT INTO ' . $db->quoteName('#__zvhistory')
            . ' (' . $db->quoteName('vkid') . ',' . $db->quoteName('taste') . ',' . $db->quoteName('updated') . ')'
            . ' VALUES (' . $vkid . ',' . $db->quote((string) $json) . ',' . $db->quote($now) . ')'
            . ' ON DUPLICATE KEY UPDATE '
            . $db->quoteName('taste') . ' = VALUES(' . $db->quoteName('taste') . '), '
            . $db->quoteName('updated') . ' = VALUES(' . $db->quoteName('updated') . ')';
        $db->setQuery($sql)->execute();
    }

    private function send(array $payload, int $status = 200): void
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, X-Zvhistory-Key');
        }

        echo $body === false ? '{"ok":false}' : $body;
        $this->app->close();
    }
}
