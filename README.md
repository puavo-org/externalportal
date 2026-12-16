# External Portal

A Nextcloud Dashboard widget providing a view of the current user's external sites. This app uses directly the sites provided by [External sites](https://apps.nextcloud.com/apps/external) API, which is thus required for meaningful usage of this app.

This app is not affiliated with the External sites app. Implementing the corresponding functionality in the External sites app would have also been a possibility - however, due to the very limited interoperability required, a separate app was chosen as a lighter solution.

![The External portal widget on the Nextcloud dashboard, in the light and dark theme](screenshots/dashboard.png)

## Requirements

- Nextcloud 33 to 35
- PHP 8.2+
- Node.js 24+
- [External sites](https://apps.nextcloud.com/apps/external) app installed and configured

## Building the app

Install dependencies and build:

```bash
npm install
npm run build
```

The app can also be built with

```bash
make
```

which creates a package `build/externalportal.tar.gz` suitable for a local installation in the `apps` directory on a Nextcloud instance.

For development with file watching:

```bash
npm run watch
```

## Linting

The PHP tooling lives in `vendor-bin`, so install the Composer dependencies once
before running it:

```bash
composer install
```

```bash
npm run lint
npm run stylelint
composer cs:check
composer psalm
```

## Releasing a new version

This section is only for the official app maintainers.

1. Update the version in `package.json` and `package-lock.json`:
   ```bash
   npm version x.x.x --no-git-tag-version
   ```
2. Update the version in `appinfo/info.xml`
3. Update `CHANGELOG.md`
4. Commit and tag the release:
   ```bash
   git add appinfo/info.xml package.json package-lock.json CHANGELOG.md
   git commit -m "vx.x.x"
   git tag vx.x.x
   git push && git push --tags
   ```
5. Set the `shared_dir` and `docker_container` variables in the Makefile to match
   your development environment
6. Build and sign the appstore package:
   ```bash
   make sign
   ```
   This uses `docker exec` to run `occ integrity:sign-app` inside the container
   named by `docker_container`, which must be running. Signing certificates must
   be placed in `~/.nextcloud/certificates/` (`externalportal.key` and
   `externalportal.crt`).

7. Upload `build/externalportal.tar.gz` to the [Nextcloud App Store](https://apps.nextcloud.com/developer/apps/releases/new)
