/**
 * FILE: assets/js/quran_data.js
 * Master Data 114 Surah Al-Qur'an (Nomor, Nama Surah, Jumlah Ayat, Juz Awal & Rentang Juz)
 * Digunakan untuk pengisian otomatis Surah, Juz, dan Batas Ayat pada Setoran Ziyadah & Muraja'ah
 */
window.SIMTS_QURAN_SURAHS = [
    { no: 1,   nama: "Al-Fatihah",     ayat: 7,   juz: [1] },
    { no: 2,   nama: "Al-Baqarah",     ayat: 286, juz: [1, 2, 3] },
    { no: 3,   nama: "Ali 'Imran",     ayat: 200, juz: [3, 4] },
    { no: 4,   nama: "An-Nisa'",       ayat: 176, juz: [4, 5, 6] },
    { no: 5,   nama: "Al-Ma'idah",     ayat: 120, juz: [6, 7] },
    { no: 6,   nama: "Al-An'am",       ayat: 165, juz: [7, 8] },
    { no: 7,   nama: "Al-A'raf",       ayat: 206, juz: [8, 9] },
    { no: 8,   nama: "Al-Anfal",       ayat: 75,  juz: [9, 10] },
    { no: 9,   nama: "At-Taubah",      ayat: 129, juz: [10, 11] },
    { no: 10,  nama: "Yunus",          ayat: 109, juz: [11] },
    { no: 11,  nama: "Hud",            ayat: 123, juz: [11, 12] },
    { no: 12,  nama: "Yusuf",          ayat: 111, juz: [12, 13] },
    { no: 13,  nama: "Ar-Ra'd",        ayat: 43,  juz: [13] },
    { no: 14,  nama: "Ibrahim",        ayat: 52,  juz: [13] },
    { no: 15,  nama: "Al-Hijr",        ayat: 99,  juz: [14] },
    { no: 16,  nama: "An-Nahl",        ayat: 128, juz: [14] },
    { no: 17,  nama: "Al-Isra'",       ayat: 111, juz: [15] },
    { no: 18,  nama: "Al-Kahfi",       ayat: 110, juz: [15, 16] },
    { no: 19,  nama: "Maryam",         ayat: 98,  juz: [16] },
    { no: 20,  nama: "Thaha",          ayat: 135, juz: [16] },
    { no: 21,  nama: "Al-Anbiya'",     ayat: 112, juz: [17] },
    { no: 22,  nama: "Al-Hajj",        ayat: 78,  juz: [17] },
    { no: 23,  nama: "Al-Mu'minun",    ayat: 118, juz: [18] },
    { no: 24,  nama: "An-Nur",         ayat: 64,  juz: [18] },
    { no: 25,  nama: "Al-Furqan",      ayat: 77,  juz: [18, 19] },
    { no: 26,  nama: "Asy-Syu'ara'",   ayat: 227, juz: [19] },
    { no: 27,  nama: "An-Naml",        ayat: 93,  juz: [19, 20] },
    { no: 28,  nama: "Al-Qashash",     ayat: 88,  juz: [20] },
    { no: 29,  nama: "Al-'Ankabut",    ayat: 69,  juz: [20, 21] },
    { no: 30,  nama: "Ar-Rum",         ayat: 60,  juz: [21] },
    { no: 31,  nama: "Luqman",         ayat: 34,  juz: [21] },
    { no: 32,  nama: "As-Sajdah",      ayat: 30,  juz: [21] },
    { no: 33,  nama: "Al-Ahzab",       ayat: 73,  juz: [21, 22] },
    { no: 34,  nama: "Saba'",          ayat: 54,  juz: [22] },
    { no: 35,  nama: "Fathir",         ayat: 45,  juz: [22] },
    { no: 36,  nama: "Yasin",          ayat: 83,  juz: [22, 23] },
    { no: 37,  nama: "Ash-Shaffat",    ayat: 182, juz: [23] },
    { no: 38,  nama: "Shad",           ayat: 88,  juz: [23] },
    { no: 39,  nama: "Az-Zumar",       ayat: 75,  juz: [23, 24] },
    { no: 40,  nama: "Ghafir",         ayat: 85,  juz: [24] },
    { no: 41,  nama: "Fushshilat",     ayat: 54,  juz: [24, 25] },
    { no: 42,  nama: "Asy-Syura",      ayat: 53,  juz: [25] },
    { no: 43,  nama: "Az-Zukhruf",     ayat: 89,  juz: [25] },
    { no: 44,  nama: "Ad-Dukhan",      ayat: 59,  juz: [25] },
    { no: 45,  nama: "Al-Jatsiyah",    ayat: 37,  juz: [25] },
    { no: 46,  nama: "Al-Ahqaf",       ayat: 35,  juz: [26] },
    { no: 47,  nama: "Muhammad",       ayat: 38,  juz: [26] },
    { no: 48,  nama: "Al-Fath",        ayat: 29,  juz: [26] },
    { no: 49,  nama: "Al-Hujurat",     ayat: 18,  juz: [26] },
    { no: 50,  nama: "Qaf",            ayat: 45,  juz: [26] },
    { no: 51,  nama: "Adz-Dzariyat",   ayat: 60,  juz: [26, 27] },
    { no: 52,  nama: "Ath-Thur",       ayat: 49,  juz: [27] },
    { no: 53,  nama: "An-Najm",        ayat: 62,  juz: [27] },
    { no: 54,  nama: "Al-Qamar",       ayat: 55,  juz: [27] },
    { no: 55,  nama: "Ar-Rahman",      ayat: 78,  juz: [27] },
    { no: 56,  nama: "Al-Waqi'ah",     ayat: 96,  juz: [27] },
    { no: 57,  nama: "Al-Hadid",       ayat: 29,  juz: [27] },
    { no: 58,  nama: "Al-Mujadilah",   ayat: 22,  juz: [28] },
    { no: 59,  nama: "Al-Hasyr",       ayat: 24,  juz: [28] },
    { no: 60,  nama: "Al-Mumtahanah",  ayat: 13,  juz: [28] },
    { no: 61,  nama: "Ash-Shaff",      ayat: 14,  juz: [28] },
    { no: 62,  nama: "Al-Jumu'ah",     ayat: 11,  juz: [28] },
    { no: 63,  nama: "Al-Munafiqun",   ayat: 11,  juz: [28] },
    { no: 64,  nama: "At-Taghabun",    ayat: 18,  juz: [28] },
    { no: 65,  nama: "Ath-Thalaq",     ayat: 12,  juz: [28] },
    { no: 66,  nama: "At-Tahrim",      ayat: 12,  juz: [28] },
    { no: 67,  nama: "Al-Mulk",        ayat: 30,  juz: [29] },
    { no: 68,  nama: "Al-Qalam",       ayat: 52,  juz: [29] },
    { no: 69,  nama: "Al-Haqqah",      ayat: 52,  juz: [29] },
    { no: 70,  nama: "Al-Ma'arij",     ayat: 44,  juz: [29] },
    { no: 71,  nama: "Nuh",            ayat: 28,  juz: [29] },
    { no: 72,  nama: "Al-Jinn",        ayat: 28,  juz: [29] },
    { no: 73,  nama: "Al-Muzzammil",   ayat: 20,  juz: [29] },
    { no: 74,  nama: "Al-Muddatstsir", ayat: 56,  juz: [29] },
    { no: 75,  nama: "Al-Qiyamah",     ayat: 40,  juz: [29] },
    { no: 76,  nama: "Al-Insan",       ayat: 31,  juz: [29] },
    { no: 77,  nama: "Al-Mursalat",    ayat: 50,  juz: [29] },
    { no: 78,  nama: "An-Naba'",       ayat: 40,  juz: [30] },
    { no: 79,  nama: "An-Nazi'at",     ayat: 46,  juz: [30] },
    { no: 80,  nama: "'Abasa",         ayat: 42,  juz: [30] },
    { no: 81,  nama: "At-Takwir",      ayat: 29,  juz: [30] },
    { no: 82,  nama: "Al-Infithar",    ayat: 19,  juz: [30] },
    { no: 83,  nama: "Al-Muthaffifin", ayat: 36,  juz: [30] },
    { no: 84,  nama: "Al-Insyiqaq",    ayat: 25,  juz: [30] },
    { no: 85,  nama: "Al-Buruj",       ayat: 22,  juz: [30] },
    { no: 86,  nama: "Ath-Thariq",     ayat: 17,  juz: [30] },
    { no: 87,  nama: "Al-A'la",        ayat: 19,  juz: [30] },
    { no: 88,  nama: "Al-Ghasyiyah",   ayat: 26,  juz: [30] },
    { no: 89,  nama: "Al-Fajr",        ayat: 30,  juz: [30] },
    { no: 90,  nama: "Al-Balad",       ayat: 20,  juz: [30] },
    { no: 91,  nama: "Asy-Syams",      ayat: 15,  juz: [30] },
    { no: 92,  nama: "Al-Lail",        ayat: 21,  juz: [30] },
    { no: 93,  nama: "Adh-Dhuha",      ayat: 11,  juz: [30] },
    { no: 94,  nama: "Al-Insyirah",    ayat: 8,   juz: [30] },
    { no: 95,  nama: "At-Tin",         ayat: 8,   juz: [30] },
    { no: 96,  nama: "Al-'Alaq",       ayat: 19,  juz: [30] },
    { no: 97,  nama: "Al-Qadr",        ayat: 5,   juz: [30] },
    { no: 98,  nama: "Al-Bayyinah",    ayat: 8,   juz: [30] },
    { no: 99,  nama: "Az-Zalzalah",    ayat: 8,   juz: [30] },
    { no: 100, nama: "Al-'Adiyat",     ayat: 11,  juz: [30] },
    { no: 101, nama: "Al-Qari'ah",     ayat: 11,  juz: [30] },
    { no: 102, nama: "At-Takatsur",    ayat: 8,   juz: [30] },
    { no: 103, nama: "Al-'Ashr",       ayat: 3,   juz: [30] },
    { no: 104, nama: "Al-Humazah",     ayat: 9,   juz: [30] },
    { no: 105, nama: "Al-Fil",         ayat: 5,   juz: [30] },
    { no: 106, nama: "Quraisy",        ayat: 4,   juz: [30] },
    { no: 107, nama: "Al-Ma'un",       ayat: 7,   juz: [30] },
    { no: 108, nama: "Al-Kautsar",     ayat: 3,   juz: [30] },
    { no: 109, nama: "Al-Kafirun",     ayat: 6,   juz: [30] },
    { no: 110, nama: "An-Nashr",       ayat: 3,   juz: [30] },
    { no: 111, nama: "Al-Lahab",       ayat: 5,   juz: [30] },
    { no: 112, nama: "Al-Ikhlash",     ayat: 4,   juz: [30] },
    { no: 113, nama: "Al-Falaq",       ayat: 5,   juz: [30] },
    { no: 114, nama: "An-Nas",         ayat: 6,   juz: [30] }
];

/**
 * Inisialisasi Sinkronisasi Otomatis Juz <-> Surah <-> Rentang Ayat + Preview Banner
 */
window.initQuranSelector = function (cfg) {
    const surahs    = window.SIMTS_QURAN_SURAHS || [];
    const elJuz     = document.getElementById(cfg.juzId);
    const elSurah   = document.getElementById(cfg.surahId);
    const elSurahEnd = document.getElementById(cfg.surahEndId);
    const elAyat1   = document.getElementById(cfg.ayatAwalId);
    const elAyat2   = document.getElementById(cfg.ayatAkhirId);
    const elPreview = document.getElementById(cfg.previewId);
    const elFilterToggle = document.getElementById(cfg.filterByJuzId);

    if (!elJuz || !elSurah) return null;

    function findSurah(nama) {
        if (!nama) return null;
        const clean = nama.trim().toLowerCase().replace(/['`’]/g, '');
        return surahs.find(s => s.nama.toLowerCase().replace(/['`’]/g, '') === clean)
            || surahs.find(s => clean.includes(s.nama.toLowerCase().replace(/['`’]/g, '')))
            || null;
    }

    function renderSurahOptions(filterJuzNum, keepSurahName) {
        const filterActive = elFilterToggle ? elFilterToggle.checked : true;
        const jNum = parseInt(filterJuzNum, 10) || 30;
        const filtered = (filterActive && jNum >= 1 && jNum <= 30)
            ? surahs.filter(s => s.juz.includes(jNum))
            : surahs;

        const listToRender = filtered.length ? filtered : surahs;
        elSurah.innerHTML = '';

        let matchedValue = '';
        listToRender.forEach(function (s) {
            const opt = document.createElement('option');
            opt.value = s.nama;
            opt.textContent = s.no + '. ' + s.nama + ' (' + s.ayat + ' Ayat — Juz ' + s.juz.join(', ') + ')';
            opt.dataset.ayat = s.ayat;
            opt.dataset.juz  = s.juz[0];
            elSurah.appendChild(opt);
            if (keepSurahName && s.nama.toLowerCase().replace(/['`’]/g, '') === keepSurahName.trim().toLowerCase().replace(/['`’]/g, '')) {
                matchedValue = s.nama;
            }
        });

        // Jika surah lama berada di luar filter Juz saat mode Edit, tambahkan & pilih
        if (keepSurahName && !matchedValue) {
            const foundAny = findSurah(keepSurahName);
            if (foundAny) {
                const opt = document.createElement('option');
                opt.value = foundAny.nama;
                opt.textContent = foundAny.no + '. ' + foundAny.nama + ' (' + foundAny.ayat + ' Ayat — Juz ' + foundAny.juz.join(', ') + ')';
                elSurah.appendChild(opt);
                matchedValue = foundAny.nama;
            } else {
                const opt = document.createElement('option');
                opt.value = keepSurahName;
                opt.textContent = keepSurahName;
                elSurah.appendChild(opt);
                matchedValue = keepSurahName;
            }
        }

        if (matchedValue) {
            elSurah.value = matchedValue;
        } else if (elSurah.options.length > 0) {
            elSurah.selectedIndex = 0;
        }

        syncEndAndPreview(false);
    }

    function syncEndAndPreview(autoSetAyatRange) {
        const chosenName = elSurah.value;
        if (elSurahEnd) elSurahEnd.value = chosenName;

        const sObj = findSurah(chosenName);
        if (sObj) {
            // Jika Juz saat ini tidak termasuk dalam Juz surah tsb, sesuaikan otomatis Juz-nya!
            const curJuz = parseInt(elJuz.value, 10) || 30;
            if (!sObj.juz.includes(curJuz)) {
                elJuz.value = sObj.juz[0];
            }
            if (elAyat1) elAyat1.max = sObj.ayat;
            if (elAyat2) elAyat2.max = sObj.ayat;

            if (autoSetAyatRange) {
                if (elAyat1) elAyat1.value = 1;
                if (elAyat2) elAyat2.value = sObj.ayat;
            } else {
                if (elAyat2 && parseInt(elAyat2.value, 10) > sObj.ayat) {
                    elAyat2.value = sObj.ayat;
                }
            }
        }

        updatePreviewText();
    }

    function updatePreviewText() {
        if (!elPreview) return;
        const sObj = findSurah(elSurah.value);
        const a1   = elAyat1 ? elAyat1.value : 1;
        const a2   = elAyat2 ? elAyat2.value : 1;
        const jz   = elJuz.value || 30;
        const totInfo = sObj ? ' (Total Surah: ' + sObj.ayat + ' Ayat)' : '';
        elPreview.innerHTML =
            '<i class="fa-solid fa-book-open-reader me-2"></i>' +
            '<strong>Juz ' + jz + '</strong> &bull; QS. <strong>' + (elSurah.value || '-') + '</strong> : Ayat <strong>' + a1 + ' s/d ' + a2 + '</strong>' +
            '<span class="text-muted ms-1">' + totInfo + '</span>';
    }

    elJuz.addEventListener('change', function () {
        renderSurahOptions(this.value, '');
        syncEndAndPreview(true);
    });

    elSurah.addEventListener('change', function () {
        syncEndAndPreview(true);
    });

    if (elFilterToggle) {
        elFilterToggle.addEventListener('change', function () {
            renderSurahOptions(elJuz.value, elSurah.value);
        });
    }

    [elAyat1, elAyat2].forEach(function (el) {
        if (el) el.addEventListener('input', updatePreviewText);
    });

    return {
        setValues: function (juz, surahName, ayatAwal, ayatAkhir) {
            elJuz.value = juz || 30;
            renderSurahOptions(elJuz.value, surahName || '');
            if (ayatAwal != null && elAyat1) elAyat1.value = ayatAwal;
            if (ayatAkhir != null && elAyat2) elAyat2.value = ayatAkhir;
            updatePreviewText();
        },
        findSurah: findSurah
    };
};
