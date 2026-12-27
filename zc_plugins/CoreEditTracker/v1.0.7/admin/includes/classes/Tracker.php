<?php
/**
 * Module: CoreEditTracker
 *
 * @requires    Zen Cart 2.1.0 or later, PHP 8.0+ with the zip extension
 * @author      Marcopolo
 * @copyright   2026
 * @license     GNU General Public License (GPL) - https://www.zen-cart.com/license/2_0.txt
 * @version     1.0.6
 * @updated     12-26-2026
 * @github      https://github.com/CcMarc/CoreEditTracker
 */
namespace Zencart\Plugins\Admin\CoreEditTracker;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

/**
 * Ties the release, the scan, the scan history and the export together. It makes no Zen Cart calls,
 * so it runs the same in the admin and from the command line.
 */
class Tracker
{
    private Storage $storage;
    public StoreLayout $layout;
    private array $pluginDirs;
    private string $major;
    private string $minor;
    public DataFolder $folder;
    private ?array $companion = null;
    public string $storeUrl = '';
    public bool $acceptCompanions = true;
    public array $pluginVersions = [];
    /** The folder where a copy of the release was left, because another store may use it. */
    public string $copiedFrom = '';

    public function __construct(Storage $storage, StoreLayout $layout, array $pluginDirs, string $major, string $minor, DataFolder $folder)
    {
        $this->storage = $storage;
        $this->layout = $layout;
        $this->pluginDirs = $pluginDirs;
        $this->major = $major;
        $this->minor = $minor;
        $this->folder = $folder;
    }

    public function storeVersion(): string
    {
        return $this->major . '.' . $this->minor;
    }

    /**
     * The release in use, or null when there is none or it is for another Zen Cart version than
     * the store runs now.
     */
    public function release(): ?array
    {
        $release = $this->savedRelease();
        if ($release === null || ($release['version'] ?? '') !== $this->storeVersion()) {
            return null;
        }
        return $release;
    }

    /**
     * The release kept from before a Zen Cart upgrade, or null. It is replaced when the owner
     * adds the zip of the version the store runs now.
     */
    public function outdatedRelease(): ?array
    {
        $release = $this->savedRelease();
        return ($release !== null && ($release['version'] ?? '') !== $this->storeVersion()) ? $release : null;
    }

    private function savedRelease(): ?array
    {
        $release = $this->storage->getState('release');
        if ($release === null || !isset($release['id']) || $this->folder->holding((string)$release['id']) === null) {
            return null;
        }
        return $release;
    }

    /**
     * Checks a zip and keeps it as the release. Nothing is kept when the check fails. A zip the owner
     * placed in the data folder ($placed) is removed there once the tracker has its own copy.
     */
    public function useZip(string $file, bool $uploaded, string $name, bool $placed = false): array
    {
        $check = ReleaseZip::inspect($file, $this->major, $this->minor);
        if (!$check['ok']) {
            return $check;
        }
        $id = $this->folder->keepZip($file, $uploaded);
        if ($id === null) {
            return ['ok' => false, 'reason' => 'cannot_store', 'detail' => ''];
        }
        if (!$this->folder->writeManifest($id, ['top' => $check['top'], 'version' => $check['version'], 'files' => $check['files']])) {
            $this->folder->remove($id);
            return ['ok' => false, 'reason' => 'cannot_store', 'detail' => ''];
        }
        if ($placed) {
            $this->folder->removePlaced($file);
        }
        $old = $this->storage->getState('release');
        if ($old !== null && isset($old['id']) && $old['id'] !== $id) {
            $this->folder->remove((string)$old['id']);
            $this->copiedFrom = $this->folder->leftCopy((string)$old['id']);
        }
        $this->folder->shared = null;
        $this->storage->setState('folder', $this->folder->toState($this->layout->catalog));
        $this->testFolder(true);
        $this->storage->setState('release', [
            'id' => $id,
            'top' => $check['top'],
            'version' => $check['version'],
            'name' => substr(preg_replace('~[^A-Za-z0-9._\- ]~', '', basename($name)), 0, 120),
            'files' => count($check['files']),
            'not_expected' => $check['not_expected'],
            'added_at' => time(),
        ]);
        return ['ok' => true, 'version' => $check['version'], 'files' => count($check['files'])];
    }

    public function folderCheck(): ?array
    {
        $check = $this->storage->getState('folder_check');
        return ($check !== null && ($check['path'] ?? '') === $this->folder->path) ? $check : null;
    }

    /**
     * Runs the folder self-test unless the folder is known to be protected or outside the web root.
     * Called from POST actions only (install, adding a release, a scan), never from a plain GET.
     */
    public function testFolder(bool $force): array
    {
        $last = $this->folderCheck();
        if (!$force && $last !== null) {
            $result = $last['result'] ?? '';
            if ($result === 'protected' || $result === 'outside') {
                return $last;
            }
        }
        $check = $this->folder->probe($this->layout->catalog, $this->storeUrl) + ['path' => $this->folder->path, 'at' => time()];
        $this->storage->setState('folder_check', $check);
        return $check;
    }

    /**
     * Moves the release to another data folder and makes that folder the one in use.
     * Returns false and changes nothing when the new folder cannot be written.
     */
    public function moveFolder(DataFolder $target): bool
    {
        $release = $this->storage->getState('release');
        $id = (string)($release['id'] ?? '');
        $old = $this->folder;
        if ($target->path === $old->path) {
            return $this->ownFolder($id);
        }
        $holder = $old->holding($id);
        $target->shared = $holder;
        if (!$target->takeOver($id)) {
            return false;
        }
        $this->copiedFrom = ($holder === null || $holder === $old) ? '' : $holder->path;
        $old->removeOwnFiles($id);
        $this->folder = $target;
        $this->storage->setState('folder', $target->toState($this->layout->catalog));
        $this->testFolder(true);
        return true;
    }

    /**
     * Gives this store its own copy of the release when the folder on record may be another store's.
     * The folder is put on record in any case: it is a new one after the store was moved to another path.
     */
    private function ownFolder(string $id): bool
    {
        if ($this->folder->shared !== null) {
            $holder = $this->folder->holding($id);
            if (!$this->folder->takeOver($id)) {
                return false;
            }
            $this->copiedFrom = ($holder === null || $holder === $this->folder) ? '' : $holder->path;
        }
        $this->storage->setState('folder', $this->folder->toState($this->layout->catalog));
        return true;
    }

    public function removeRelease(): void
    {
        $release = $this->storage->getState('release');
        if ($release !== null && isset($release['id'])) {
            $this->folder->remove((string)$release['id']);
            $this->copiedFrom = $this->folder->leftCopy((string)$release['id']);
        }
        $this->storage->setState('release', null);
    }

    /**
     * What companion plugins declare: the files they own and the endings of marker copies.
     */
    public function companion(): array
    {
        if (!$this->acceptCompanions) {
            return $this->companion ??= ['present' => false, 'off' => true, 'owned' => [], 'endings' => [], 'refused' => []];
        }
        return $this->companion ??= Companion::read($this->layout->catalog, $this->pluginDirs);
    }

    public function releaseZip(): ?ReleaseZip
    {
        $release = $this->release();
        $holder = $release === null ? null : $this->folder->holding((string)$release['id']);
        return $holder === null ? null : new ReleaseZip($holder->zipFile((string)$release['id']), (string)$release['top']);
    }

    private function manifest(array $release): ?array
    {
        $holder = $this->folder->holding((string)$release['id']);
        return $holder === null ? null : $holder->readManifest((string)$release['id']);
    }

    /**
     * Newest scan first, at most two.
     */
    public function lastScans(): array
    {
        return $this->storage->latestScans(2);
    }

    /**
     * Whether the results of a scan still hold: it used the release in use now, and this version of the
     * tracker made it. Another version can have other rules, above all for what may be a secret.
     */
    public function isCurrent(?array $scan): bool
    {
        $release = $this->release();
        return $scan !== null && $release !== null
            && ($scan['release'] ?? '') === $release['id'] && ($scan['tracker'] ?? '') === self::version();
    }

    /**
     * The version of the tracker, which is the name of its folder.
     */
    private static function version(): string
    {
        return basename(dirname(__DIR__, 3));
    }

    /**
     * An export's rescan is saved for its hashes, but the change marks of later scans are still
     * counted from the last scan the owner looked at.
     */
    public function scan(bool $full, bool $forExport = false): ?array
    {
        $release = $this->release();
        if ($release === null) {
            return null;
        }
        $this->ownFolder((string)$release['id']);
        $manifest = $this->manifest($release);
        if ($manifest === null) {
            return null;
        }
        $this->testFolder(false);
        $scans = $this->storage->latestScans(10);
        $last = $scans[0]['data'] ?? null;
        $looked = null;
        foreach ($scans as $scan) {
            if (empty($scan['data']['export'])) {
                $looked = $scan['data'];
                break;
            }
        }
        $hashes = is_array($last) ? ($last['rows'] ?? []) : [];
        $previous = is_array($looked) ? ($looked['rows'] ?? []) : $hashes;
        $scanner = new Scanner($this->layout, $manifest['files'], $this->releaseZip(), $this->companion(), $previous, $full, $this->isCurrent($last), $hashes);
        $data = $scanner->run();
        $data['release'] = $release['id'];
        $data['version'] = $release['version'];
        $data['tracker'] = self::version();
        $data['export'] = $forExport;
        $this->storage->saveScan($data);
        return $data;
    }

    public function export(array $options): ?array
    {
        $scan = $this->scan(true, true);
        $zip = $this->releaseZip();
        $release = $this->release();
        $manifest = $release === null ? null : $this->manifest($release);
        if ($scan === null || $zip === null || $manifest === null) {
            return null;
        }
        $options += ['templates' => $this->layout->templates, 'plugins' => $this->pluginVersions];
        return ExportBuilder::build($scan, $this->layout, $zip, $this->companion(), (string)$scan['version'], $options, $manifest['files']);
    }
}
