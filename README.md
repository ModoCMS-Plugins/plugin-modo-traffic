# Modo Traffic

[English version](README.en.md)

**Raporty ruchu dla Modo CMS 3.x** — czytają wbudowaną tabelę `visits`, więc
nie dodają nowego trackera, nie ustawiają cookies i nie wysyłają danych do
zewnętrznych usług.

Repozytorium: [ModoCMS-Plugins/plugin-modo-traffic](https://github.com/ModoCMS-Plugins/plugin-modo-traffic)

☕ Wsparcie: [ko-fi.com/multicolorplugins](https://ko-fi.com/multicolorplugins)

---

## 1. Instalacja

1. Pobierz repozytorium (**Code → Download ZIP**) albo sklonuj je.
2. Skopiuj **zawartość** do `plugins/modo-traffic/`.
3. Włącz **Modo Traffic** w **Wtyczki → Wtyczki**.
4. Otwórz **Wtyczki → Modo Traffic**.
5. Wyczyść cache stron, jeśli jest włączony.

Wymagania: PHP 8.0+, Modo CMS 3.0+.

---

## 2. Funkcje

- odsłony, unikalni w ujęciu dziennym i dzisiejszy ruch,
- wykres słupkowy dziennego ruchu,
- najpopularniejsze strony z odsłonami i unikalnymi,
- przeglądarki, systemy operacyjne i typy urządzeń,
- wybór okresu 7/30/90/365 dni,
- widget na pulpicie,
- PL/EN, dark/light admin.

---

## 3. Skąd dane

Dane pochodzą z core’owej tabeli `visits` (klasa `Core\Analytics`). Wtyczka:

- **nie** dodaje nowego trackera,
- **nie** ustawia własnych cookies,
- **nie** wysyła danych na zewnątrz,
- korzysta z już zanonimizowanego `ip_hash` i User-Agenta.

---

## 4. Czego nie ma

Core’owa tabela `visits` nie przechowuje:

- źródeł ruchu (`referrer`),
- krajów,
- szczegółowych ścieżek lejka.

Dlatego tych raportów nie ma. Boty i administratorzy są wykluczani już przez
core’owy `Analytics`. Dodatkowo Modo hashuje IP **per dzień**, więc „unikalni”
w dłuższym okresie są sumą dziennych hashy — ta sama osoba może zostać
policzona w kilku dniach.

---

## 5. Panel

- **Przegląd** — karty, dzienny wykres, top 5 stron, przeglądarki,
- **Strony** — pełna lista do 100 pozycji,
- **Technologia** — przeglądarki, systemy, urządzenia,
- **Ustawienia** — domyślny okres i widget pulpitu,
- **Pomoc** — źródło danych i ograniczenia.

---

## 6. Inspiracja

- **TrafficLens** — **risingisland**, [repo](https://github.com/GetSimpleCMS-CE-plugins/plugin-TrafficLens). Inspiracja funkcjonalna; implementacja dla Modo CMS została napisana od zera i nie kopiuje kodu oryginału.

---

## 7. Licencja

MIT — szczegóły w pliku [LICENSE](LICENSE).
