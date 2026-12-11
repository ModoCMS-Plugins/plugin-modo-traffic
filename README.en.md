# Modo Traffic

[Polska wersja](README.md)

**Traffic reports for Modo CMS 3.x** — they read the built-in `visits` table, so
they add no tracker, set no cookies and send no data to external services.

Repository: [ModoCMS-Plugins/plugin-modo-traffic](https://github.com/ModoCMS-Plugins/plugin-modo-traffic)

☕ Support: [ko-fi.com/multicolorplugins](https://ko-fi.com/multicolorplugins)

---

## 1. Installation

1. Download the repository (**Code → Download ZIP**) or clone it.
2. Copy the **contents** into `plugins/modo-traffic/`.
3. Enable **Modo Traffic** in **Plugins → Plugins**.
4. Open **Plugins → Modo Traffic**.
5. Clear the page cache if caching is enabled.

Requirements: PHP 8.0+, Modo CMS 3.0+.

---

## 2. Features

- views, daily unique hashes and today's traffic,
- daily traffic bar chart,
- top pages with views and unique visitors,
- browsers, operating systems and device types,
- 7/30/90/365-day period selector,
- dashboard widget,
- PL/EN, dark/light admin.

---

## 3. Data source

Data comes from the core `visits` table (`Core\Analytics`). The plugin:

- adds **no** new tracker,
- sets **no** cookies of its own,
- sends no data outside the site,
- uses the already anonymised `ip_hash` and User-Agent.

---

## 4. What is not available

The core `visits` table does not store:

- referrers,
- countries,
- detailed funnel paths.

Those reports are therefore not available. Bots and administrators are already
excluded by the core `Analytics` class. Modo hashes the visitor IP **per day**,
so period “unique” counts are daily hashes and may include the same person on
several days.

---

## 5. Admin

- **Overview** — cards, daily chart, top 5 pages, browsers,
- **Pages** — full list up to 100 rows,
- **Technology** — browsers, systems, devices,
- **Settings** — default period and dashboard widget,
- **Help** — data source and limitations.

---

## 6. Credits

- **TrafficLens** — **risingisland**, [repo](https://github.com/GetSimpleCMS-CE-plugins/plugin-TrafficLens). Functional inspiration only; the Modo CMS implementation was written independently and does not copy the original code.

---

## 7. License

MIT — see [LICENSE](LICENSE).
