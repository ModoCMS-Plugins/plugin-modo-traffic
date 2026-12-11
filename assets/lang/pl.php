<?php

declare(strict_types=1);

/**
 * Polish dictionary.
 *
 * @return array<string,string>
 */
return [
    'Modo Traffic' => 'Modo Traffic',
    'Traffic reports from the built-in visits table.' => 'Raporty ruchu z wbudowanej tabeli visits.',
    'Traffic reports from Modo visits: pages, browsers, operating systems and devices.' => 'Raporty ruchu z odwiedzin Modo: strony, przeglądarki, systemy i urządzenia.',
    'Overview' => 'Przegląd',
    'Pages' => 'Strony',
    'Technology' => 'Technologia',
    'Settings' => 'Ustawienia',
    'Help' => 'Pomoc',
    'Views' => 'Odsłony',
    'Unique visitors' => 'Unikalni (dziennie)',
    'Today' => 'Dzisiaj',
    'Last %d days' => 'Ostatnie %d dni',
    'Pages in the last %d days' => 'Strony w ostatnich %d dniach',
    'days' => 'dni',
    'Top pages' => 'Najpopularniejsze strony',
    'All pages' => 'Wszystkie strony',
    'Page' => 'Strona',
    'Name' => 'Nazwa',
    'Unique' => 'Unikalne (dziennie)',
    'Share' => 'Udział',
    'Browsers' => 'Przeglądarki',
    'Operating systems' => 'Systemy operacyjne',
    'Devices' => 'Urządzenia',
    'No visits in this period.' => 'Brak odwiedzin w tym okresie.',
    'Traffic' => 'Ruch',
    'Details' => 'Szczegóły',
    'views' => 'odsłon',
    'unique' => 'unikalnych/dzień',
    'Default period (days)' => 'Domyślny okres (dni)',
    'Show a traffic widget on the dashboard' => 'Pokazuj widget ruchu na pulpicie',
    'Save settings' => 'Zapisz ustawienia',
    'Settings saved.' => 'Ustawienia zostały zapisane.',
    'Invalid security token.' => 'Nieprawidłowy token bezpieczeństwa.',
    'You do not have permission to manage traffic reports.' => 'Brak uprawnień do zarządzania raportami ruchu.',
    'Data source' => 'Źródło danych',
    'Reports read the core visits table. The plugin does not add a new tracker, does not set cookies and does not send data to external services.' => 'Raporty czytają core’ową tabelę visits. Wtyczka nie dodaje nowego trackera, nie ustawia cookies i nie wysyła danych do zewnętrznych usług.',
    'What is available' => 'Co jest dostępne',
    'views and unique visitors (IP hash from the core tracker),' => 'odsłony i unikalni odwiedzający (hash IP z core’owego trackera),',
    'top pages with views and unique visitors,' => 'najpopularniejsze strony z odsłonami i unikalnymi odwiedzającymi,',
    'browsers, operating systems and device types parsed from the User-Agent.' => 'przeglądarki, systemy operacyjne i typy urządzeń na podstawie User-Agenta.',
    'Limitations' => 'Ograniczenia',
    'The core visits table does not store referrers or countries, so those reports are not available. Bot and admin traffic is already excluded by the core Analytics class.' => 'Core’owa tabela visits nie przechowuje źródeł ani krajów, więc takich raportów nie ma. Ruch botów i administratorów jest już wykluczany przez core’ową klasę Analytics. Modo hashuje IP odwiedzającego per dzień, więc unikalni w okresie to sumy dziennych hashy — ta sama osoba może być policzona w kilku dniach.',
];
