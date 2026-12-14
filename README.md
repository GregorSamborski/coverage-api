# Coverage API

A self-hosted Laravel API for UK broadband and mobile coverage, used in production by [Downswitch](https://downswitch.co.uk). It provides fixed broadband statistics by postcode and local authority, postcode metadata from postcodes.io, and address-level mobile coverage predictions from Ofcom.

## Run locally

You'll need Docker with the Compose plugin and a shell. The development stack uses PHP 8.5, Nginx and MySQL 8.4.

```bash
git clone https://github.com/GregorSamborski/coverage-api.git
cd coverage-api
cp .env.example .env
```

Set `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD` in `.env` before running Compose. The bundled MySQL service is reachable at `DB_HOST=db` over the project's default network. If your Linux account differs from UID and GID 1000, set `COVERAGE_UID` and `COVERAGE_GID` to match it so the container can write to the checkout.

```bash
mkdir -p storage/app/public storage/framework/cache/data \
  storage/framework/sessions storage/framework/views storage/logs

docker compose build app nginx
docker compose run --rm --no-deps app composer install --prefer-dist --no-interaction
docker compose run --rm --no-deps app php artisan key:generate
docker compose up -d --wait db
docker compose run --rm --no-deps app php artisan migrate
docker compose up -d nginx

curl --fail http://127.0.0.1:9300/up
```

The first data-backed smoke test is the area list. With an empty database it returns `{"data_period":null,"areas":[]}`.

```bash
curl --fail http://127.0.0.1:9300/api/v1/coverage/areas
```

The production Compose file, deployment workflow and sync script describe the maintainer's deployment. The commands above use only the development stack.

## Import fixed broadband data

Download the fixed broadband coverage archive from [Ofcom's Connected Nations Spring 2026 release](https://www.ofcom.org.uk/phones-and-broadband/coverage-and-speeds/connected-nations-update-spring-2026). Extract the relevant CSVs into the paths below. The repository ships without Ofcom CSVs or database dumps.

| Dataset | Where to put the extracted CSVs |
| --- | --- |
| Residential postcode coverage | `datafiles/postcode_res_files_r1/` containing files named `YYYYMM_fixed_pc_coverage_res_r1_REGION.csv` |
| Local and unitary authority coverage (LAUA) | `datafiles/laua_coverage_r1/202601_fixed_laua_coverage_r1.csv` |

```bash
docker compose exec app php artisan ofcom:import /app/datafiles/postcode_res_files_r1
docker compose exec app php artisan ofcom:import-laua 202601_fixed_laua_coverage_r1.csv
```

The LAUA command expects the Ofcom r1 filename and headers. The date in the filename becomes the data period. The postcode import works in batches and can take a while for a full UK snapshot.

For browser-based postcode imports, open a local Tinker session with `docker compose exec app php artisan tinker` and create a user. Choose your own password. The model hashes it when saving.

```php
App\Models\User::create([
    'name' => 'Local admin',
    'email' => 'admin@example.test',
    'password' => 'replace-with-your-own-password',
]);
```

Exit Tinker, start the import worker with `docker compose up -d worker` and sign in at `http://127.0.0.1:9300/admin/login`. Keep the CLI for LAUA imports. Run the CLI postcode import and the dashboard postcode import at separate times.

## Configure mobile lookups

Set `OFCOM_MOBILE_URL` to the upstream postcode lookup base URL, without a trailing postcode, and `OFCOM_MOBILE_PRIMARY_KEY` to your own subscription key. Recreate the application service after editing `.env`.

```bash
docker compose up -d nginx
```

The adapter appends the normalised postcode and expects an upstream JSON object with `PostCode` and an `Availability` array. Check those fields against your subscription. The [Ofcom developer portal](https://api.ofcom.org.uk/) lists separate 2G and 4G/5G APIs and announces the retirement of the legacy mobile API. Compatibility with the newer endpoints has not been verified.

The app refreshes cached lookups after 21 days and may serve a cached result less than 30 days old when the upstream lookup fails. Check the terms for your [Ofcom API subscription](https://api.ofcom.org.uk/) before enabling caching or sharing address-level results. Fixed broadband CSVs have their own licensing and attribution terms on the corresponding release page.

## API reference

All routes below accept `GET` and return JSON. Postcodes may be lowercase or include spaces, provided spaces are URL-encoded.

| Route | Response |
| --- | --- |
| `/api/v1/postcodes/{postcode}` | Postcode, country, region, local authority district, coordinates and other geographic metadata from [postcodes.io](https://postcodes.io/). Requires internet access for an uncached lookup. |
| `/api/v1/coverage/{postcode}` | Latest imported Ofcom residential statistics for the postcode, including coverage, speed bands, fixed wireless and the source revision. |
| `/api/v1/coverage/areas` | Latest imported snapshot of full-fibre, gigabit and below-30-Mbit/s figures by local or unitary authority. |
| `/api/v1/coverage/mobile/{postcode}` | Upstream mobile predictions within the postcode and the time the result was fetched. Requires a compatible Ofcom API subscription for uncached lookups. |

```bash
curl -i http://127.0.0.1:9300/api/v1/coverage/EH111DB
curl -i http://127.0.0.1:9300/api/v1/postcodes/EH111DB
```

The postcode lookup routes return `422` for invalid syntax and `404` when a record is unavailable. Mobile coverage can also return `503` when the upstream service cannot provide a usable result and there is no eligible cached copy. Fixed coverage percentages apply to premises in the published snapshot. Use a provider's address checker to confirm what can be ordered at an individual property.

## Contributing

Run the test suite after starting the development stack.

```bash
docker compose exec app php artisan test
```

Open an issue for bugs or proposed changes. Include the dataset period, file type and a minimal example where relevant. Please use synthetic addresses and keep subscription keys, environment files and raw address-level responses out of issues and pull requests.
