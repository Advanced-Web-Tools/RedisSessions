# Development Build & Deploy Tool
This tool automates the process of building and deploying your **Advanced Web Tools** package (plugins, themes, or systems) from your local development environment to a remote server. It packages your project into a zip file and can push it to a running instance for rapid testing.
## Features
- **Automated Packaging**: Creates a zip archive of your project based on your `manifest.json`.
- **Remote Installation**: Deploys the package to a remote server for instant testing.
- **Fast Build Mode**: Uses a caching system to package only the files that have changed, significantly speeding up the build process.
- **Flexible Configuration**: Customize build paths, naming conventions, and remote server details.

## Prerequisites
- PHP installed on your system.
- Composer. Run `composer install --working-dir=RedisSessions --no-dev` from the repository root before building.
- The `php-curl` extension must be enabled for remote installation.
- The `php-zip` extension must be enabled for packaging.

## Setup & Configuration
Use `build/dev_env.json` for custom build paths and remote installation. A build with `--no-install` can run without this file and defaults to `releases/RedisSessions-<version>.zip`.
``` json
{
  "release_folder": "releases",
  "build_save_format": "<name>-<version>",
  "address": "http://localhost:3000",
  "remote_install_path": "/dev/install",
  "devSecret": "12345678"
}
```
#### Configuration Options:

| Key | Description |
| --- | --- |
| `release_folder` | The directory where your packaged `.zip` files will be saved. |
| `build_save_format` | A template for your zip file's name. Supported placeholders: `<name>`, `<version>`, `<description>`, `<author>`, `<license>`. These are pulled from your `manifest.json`. |
| `address` | The base URL of your remote test server (e.g., `http://my-test-site.com`). |
| `remote_install_path` | The specific endpoint on the remote server that handles the package installation (e.g., `/dev/install`). |
| `devSecret` | A secret key that must match the one on your remote server to authorize the installation. |
## Usage
Use the (Windows) or (Linux/macOS) scripts from your project's root directory to run the tool. `build.bat` `build.sh`
### Windows
``` bash
build.bat [options]
```
### Linux / macOS
First, make the script executable:
``` bash
chmod +x build.sh
```
Then, run it:
``` bash
./build.sh [options]
```
### Command-Line Options
You can pass the following options to the build scripts:
- `--install`: Automatically installs the package on the remote server after building. Without this flag, the script will only build the package and then ask for confirmation before installing.
- `--no-install`: Builds the ZIP without prompting or installing.
- `--fast`: Enables "Fast Build" mode. In this mode, the script only includes files that have been modified since the last build, making the process much quicker.

### Examples
**1. Build the package only:**
``` bash
# Windows
build.bat --no-install

# Linux / macOS
./build.sh --no-install
```
**2. Build the package and automatically install it:**
``` bash
# Windows
build.bat --install

# Linux / macOS
./build.sh --install
```
**3. Perform a fast build and install it:**
``` bash
# Windows
build.bat --fast --install

# Linux / macOS
./build.sh --fast --install
```
## How "Fast Build" Works
When you use the `--fast` flag, the script creates a cache file at `build/.file_cache.json`. This file stores a hash of each file included in the zip. On subsequent fast builds, the script checks each file against its cached hash. If the file hasn't changed, it's skipped. If it has changed (or is new), it's included in the package and its new hash is saved.
To force a full rebuild, you can simply delete the `build/.file_cache.json` file.

## GitHub Actions

The **Build** workflow checks PHP syntax, builds the ZIP and uploads it as an artifact on pushes and pull requests targeting `main`. It can also be started manually.

Run **Update** on `main` to bump and commit the minor version in the manifest, for example from `1.0.1` to `1.1.0`. The resulting version is available in **Release** using the `manifest` option.

Run **Release** from the **Actions** tab on `main` to publish a GitHub release. Choose the version in the manifest, a version bump, or an explicit version. Use `rerelease` to replace the latest release ZIP with a build of the current branch at that release's version.

## Enabling Remote Installation (Server-Side)

> **SECURITY WARNING**: This feature is for development purposes only. Ensure it is disabled in any production environment to prevent unauthorized code execution.
>

To allow the script to install packages, you must configure your remote server:
1. Open your server's `awt_config.php` file.
2. Set `DEBUG` and `REMOTE_INSTALL_FOR_DEVS` to `true`.
3. Ensure the `dev_secret` in `awt_config.php` matches the `devSecret` in your local file. `build/dev_env.json`
