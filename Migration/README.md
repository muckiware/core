# Migrations of muckiware/core

Database migrations of `muckiware/core` live in `Migration/V6_<major>/` with the namespace
`Muckiware\Core\Migration\V6_<major>`, e.g. `Migration/V6_7/Migration1796000000AddFoo.php`.

They are part of the Shopware core migration sources (`core.V6_x`):

- `MigrationDirectoryCompilerPass` (registered in `Framework/Framework.php`) adds the directories to
  the `core.V6_x` migration sources of the regular kernel.
- `Installer/Database/MigrationCollectionFactory` adds them for the web installer.

They run with `bin/console system:update:finish` or `bin/console database:migrate core --all`. The
MuckiSafe image runs `system:update:finish` on every container start with a new image.

Only directories up to the current Shopware major version are executed, so migrations for
Shopware 6.7 go into `V6_7`.
