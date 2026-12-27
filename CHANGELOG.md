# Core Edit Tracker Changelog

File headers (`@version` / `@updated`) record the release that last modified
each file, not the current release, the same convention as Zen Cart core.

## v1.0.7 (12-27-2026)

Line endings

- Bug fix: on a store where every file has Windows line endings, for example
  because its files went through Git on a Windows PC, the scan could run out
  of time. The page then ended in an error each time it was opened. Such a
  store is scanned as fast as any other now.
- A file with other line endings shows the lines you really changed. Before,
  every line counted as changed.
- A template file that is an exact copy is no longer marked "Line endings only"
  as well.
- The instructions in the export say that a file with other line endings only
  holds no change to carry over.
- Files in which most lines differ are compared much faster.
- A scan and an export have up to ten minutes when Zen Cart gives admin pages
  less.

Data folder

- When `cache/` in your store is a link to another folder, each store has its
  own subfolder there. Stores that share such a folder no longer remove each
  other's release zip. The first time, the old copy stays and a message says
  where it is.
- On a Windows server, the page says whether the web can reach the data
  folder. It could not test the folder before.

## v1.0.6 (12-26-2026)

Passwords and keys

- Bug fix: the better screen of v1.0.4 and v1.0.5 also reaches a store that
  upgrades. A file that an earlier version had scanned kept its old result, so
  a password in it was shown in Compare and went into the export. An export
  you made before can hold such a file. The first scan after the upgrade
  compares every edited file again, so it takes longer once.
- Compare also screens the lines it shows. It went by the last scan alone
  before, and missed a password added to the file after it.

Data folder

- Bug fix: a store whose cache setting leads into another store no longer
  removes the release zip of that store. In any cache folder but its own
  `cache/`, each store has its own subfolder.
- When the cache setting of a store changes, the tracker goes on using the
  data folder it has.
- When an old copy of the release zip stays because another store may use it,
  a message says where it is, also after you add another zip, remove the zip
  or uninstall.
- No PHP warnings when the cache setting leads to a folder that `open_basedir`
  keeps PHP out of.

Export

- Bug fix: a template file whose name is not valid UTF-8, such as an image with
  an umlaut that was uploaded in an older encoding, no longer leaves
  `MANIFEST.json` empty. Such a file was also listed as changed at every scan.

Other

- README: the example for plugin authors gave the base a name that the tracker
  refuses. It has one that works now.

## v1.0.5 (12-25-2026)

Data folder

- Bug fix: a store no longer removes the release zip of a store in one of its
  subfolders. That could happen when its database was a copy of that store's
  database. It gets its own data folder and its own copy, also when it was
  already upgraded to v1.0.4.
- A store that was moved to another path finds the release zip in its own
  cache folder and does not ask for it again.
- When the upgrade cannot copy the release zip, a message says so.
- README: a note for a subdomain whose web root lies inside another site.

Other

- The screen for passwords and keys also flags a line that is too long for
  PHP to check.
- The manifest names the oldest Zen Cart version, for the check that Zen Cart
  3.0.0 adds.

## v1.0.4 (12-24-2026)

Release zip

- Bug fix: a release zip can be added on PHP 8.0 and 8.1. Before, the page
  stopped with an error.
- A zip given by its path stays where it is, also when that is inside the data
  folder.
- A zip that would be larger than 256 MB when unpacked is refused.

Data folder

- Bug fix: stores that use the same data folder of your choice no longer
  delete each other's release zip. Each store has its own subfolder there, and
  only the zip of this store is removed.
- Bug fix: a staging copy made from the live store's database no longer
  removes the live store's zip. It gets its own data folder and its own copy.
- Bug fix: no PHP warnings on servers that limit PHP to the web root with
  `open_basedir`.
- Coming from an earlier version with a folder of your choice, the release zip
  is copied into the new subfolder. The old copy stays, and a message says
  where it is.

Compare and export

- Bug fix: the "equal lines" links in Compare show the whole file. They led
  back to the list.
- The screen for passwords and keys also finds names such as `$db_pass`,
  `$pass`, `$pw` and `smtp_pass`, values with spaces, and a password given
  straight to a function such as `mysqli_connect()`.

Tested on PHP 8.0 to 8.5.

## v1.0.3 (12-24-2026)

- Uninstall also removes the plugin's entries from the admin profiles.
- On a Zen Cart version before 2.1.0 the installer shows a message instead
  of an error page.
- Long file names in the Notes column wrap. They covered the Peek and
  Compare links before.
- Tested on Zen Cart 2.1.0, 2.1.1 and 2.2.3 as well. The manifest and the
  README's compatibility table say so.
- No change to scanning, compare or export.

## v1.0.2 (11-22-2026)

Two more ways through the first screen, for servers where the upload does
not fit.

- New option on the first screen: give the full path of a release zip that
  is already on the server. It is checked like an upload, the tracker keeps
  its own copy and your file stays where it is.
- When the server's upload limit is too small for the Zen Cart zip, or
  uploads are turned off, the page says so and puts the path option first.
- The upload limit shown is the smaller of `upload_max_filesize` and
  `post_max_size`.
- No change to scanning, compare or export.

## v1.0.1 (11-22-2026)

HTML fixes on the admin page. No change to scanning, compare or export.

- The (i) tip beside the page title and the card titles is no longer placed
  inside the heading element.
- "A folder I choose" on the data folder card no longer wraps two form
  controls in one label.
- The "Use this file" form in the list of zip files found in the data folder
  no longer sits inside a `span`.
- Striped backgrounds use the longer gradient syntax, which older CSS
  validators accept.

## v1.0.0 (11-21-2026)

First release.

- Compares the store with the official Zen Cart zip of the version it runs.
  The zip is checked, kept whole under a name nobody can guess and never
  unpacked.
- Lists core edits, template overrides and missing files, grouped by folder,
  with search, sort and a peek at each file's first change.
- Covers every template assigned in Template Selection and pairs each
  override with the Zen Cart file it replaces.
- Marks files newly edited, changed again, back to stock or newly missing
  since the scan before. The last ten scans are kept.
- Compare view, side by side or inline, with the differing characters
  marked, a change map, whole file view, ignore whitespace and copy as patch.
- Export: one zip with each changed file and its Zen Cart original beside it
  as `.ORIGINAL`, Zen Cart's sample configure files for reference, a
  `MANIFEST.json` and a `README.md` on how to carry the edits to a new
  release.
- Data folder beside the web root, in the store cache folder or in a folder
  you choose, with a web access test. It can be changed after install.
- Detects a Zen Cart upgrade and asks for the new version's release zip.
- Configure files are never opened. Files that may hold a secret are flagged,
  shown masked and left out of the export by default.
- An optional helper class lets another plugin declare the files it owns, a
  verified copy of each and its marker file endings. The setting Accept
  companion plugins switches this off.
- All page text is in language files.
