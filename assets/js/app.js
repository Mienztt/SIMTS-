/**
 * FILE: assets/js/app.js
 * Script Interaksi Sidebar Responsif & Inisialisasi DataTables SIMS
 */
document.addEventListener('DOMContentLoaded', function () {
    const btnToggle = document.getElementById('btnToggleSidebar');
    const sidebar   = document.getElementById('simtsSidebar');
    const overlay   = document.getElementById('sidebarOverlay');

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('show');
        if (overlay) overlay.classList.remove('show');
    }

    if (btnToggle && sidebar && overlay) {
        btnToggle.addEventListener('click', function () {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        });
        overlay.addEventListener('click', closeSidebar);
    }

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 992) {
            closeSidebar();
        }
    });

    // Inisialisasi DataTables Standar (.datatable-siata)
    if (window.jQuery && $.fn.DataTable) {
        $('.datatable-siata').each(function () {
            if (!$.fn.DataTable.isDataTable(this)) {
                $(this).DataTable({
                    pageLength: 10,
                    language: {
                        search: "Cari:",
                        lengthMenu: "Tampilkan _MENU_ data",
                        info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                        infoEmpty: "Data tidak tersedia",
                        zeroRecords: "Data yang dicari tidak ditemukan",
                        paginate: {
                            first: "Awal",
                            last: "Akhir",
                            next: "&raquo;",
                            previous: "&laquo;"
                        }
                    }
                });
            }
        });

        // Inisialisasi DataTables dengan Tombol Export Excel / PDF / Print yang Rapi (.datatable-export)
        $('.datatable-export').each(function () {
            if (!$.fn.DataTable.isDataTable(this)) {
                const $tbl = $(this);

                // Deteksi indeks kolom yang boleh di-export (kecualikan kolom Action / Aksi)
                const exportCols = [];
                $tbl.find('thead th').each(function (idx) {
                    const txt = $(this).text().trim().toLowerCase();
                    if (txt !== 'action' && txt !== 'aksi') {
                        exportCols.push(idx);
                    }
                });

                // Ambil judul laporan & tanggal cetak
                const h3Title = document.querySelector('main h3')?.textContent?.trim()
                    || document.title.replace(/\s*-\s*SIMS.*$/i, '').trim()
                    || 'Laporan SIMS Rumah Qur\'an Qurthuba';
                const now = new Date();
                const tglIso = now.toISOString().slice(0, 10);
                const tglIndo = now.toLocaleDateString('id-ID', {
                    day: '2-digit', month: 'long', year: 'numeric'
                });
                const safeFileName = 'SIMS_Qurthuba_' + h3Title.replace(/[^a-zA-Z0-9]+/g, '_').replace(/^_|_$/g, '') + '_' + tglIso;

                const cleanExportOptions = {
                    columns: exportCols,
                    format: {
                        body: function (data) {
                            const div = document.createElement('div');
                            div.innerHTML = data;
                            // Hapus elemen ikon atau tombol tersembunyi
                            div.querySelectorAll('button, .btn, i, svg').forEach(el => el.remove());
                            // Rapikan spasi dan baris baru
                            return (div.textContent || div.innerText || '')
                                .replace(/\u00A0/g, ' ')
                                .replace(/[ \t]+/g, ' ')
                                .replace(/\s*\n\s*/g, ' | ')
                                .replace(/(\s*\|\s*){2,}/g, ' | ')
                                .replace(/^\s*\|\s*|\s*\|\s*$/g, '')
                                .trim();
                        }
                    }
                };

                $tbl.DataTable({
                    dom: "<'row align-items-center mb-3 g-2'<'col-md-6'B><'col-md-6'f>>" +
                         "<'row'<'col-12'tr>>" +
                         "<'row align-items-center mt-3 g-2'<'col-md-6'i><'col-md-6'p>>",
                    buttons: {
                        dom: {
                            button: {
                                className: 'btn'
                            }
                        },
                        buttons: [
                            {
                                extend: 'excelHtml5',
                                text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                                className: 'btn-outline-success bg-white btn-sm rounded-2 px-3 me-2 fw-semibold',
                                filename: safeFileName,
                                title: 'RUMAH QUR\'AN QURTHUBA — ' + h3Title,
                                messageTop: 'Yayasan Islamic Qurthuba Bandung | Dicetak: ' + tglIndo,
                                exportOptions: cleanExportOptions
                            },
                            {
                                extend: 'pdfHtml5',
                                text: '<i class="fa-solid fa-file-pdf me-1"></i> PDF',
                                className: 'btn-outline-danger bg-white btn-sm rounded-2 px-3 me-2 fw-semibold',
                                filename: safeFileName,
                                title: h3Title,
                                orientation: 'landscape',
                                pageSize: 'A4',
                                exportOptions: cleanExportOptions,
                            customize: function (doc) {
                                doc.pageMargins = [28, 26, 28, 34];
                                doc.defaultStyle.fontSize = 8.5;
                                doc.defaultStyle.color = '#1e293b';

                                // Ganti judul bawaan dengan Kop Resmi Rumah Qur'an Qurthuba
                                doc.content.splice(0, 1, {
                                    stack: [
                                        {
                                            text: "RUMAH QUR'AN QURTHUBA",
                                            fontSize: 14,
                                            bold: true,
                                            color: '#163c3e',
                                            alignment: 'center',
                                            margin: [0, 0, 0, 2]
                                        },
                                        {
                                            text: 'Yayasan Islamic Qurthuba Bandung • Perum. Griya Ranca Indah 1 Blok B1 No. 7, Kec. Rancaekek, Kab. Bandung',
                                            fontSize: 8,
                                            color: '#64748b',
                                            alignment: 'center',
                                            margin: [0, 0, 0, 6]
                                        },
                                        {
                                            canvas: [
                                                { type: 'line', x1: 0, y1: 0, x2: 786, y2: 0, lineWidth: 1.5, lineColor: '#1b5e63' },
                                                { type: 'line', x1: 0, y1: 3, x2: 786, y2: 3, lineWidth: 0.6, lineColor: '#c4ab82' }
                                            ],
                                            margin: [0, 0, 0, 10]
                                        },
                                        {
                                            columns: [
                                                { text: h3Title, fontSize: 11, bold: true, color: '#0f172a' },
                                                { text: 'Dicetak: ' + tglIndo, fontSize: 8.5, color: '#475569', alignment: 'right' }
                                            ],
                                            margin: [0, 0, 0, 8]
                                        }
                                    ]
                                });

                                // Rapikan tabel agar memenuhi lebar halaman A4 landscape
                                const tableNode = doc.content.find(c => c.table);
                                if (tableNode && tableNode.table && tableNode.table.body.length > 0) {
                                    const colCount = tableNode.table.body[0].length;
                                    const widths = [];
                                    for (let i = 0; i < colCount; i++) {
                                        widths.push(i === 0 ? 26 : '*');
                                    }
                                    tableNode.table.widths = widths;
                                    tableNode.table.headerRows = 1;

                                    // Gaya header & zebra striping
                                    tableNode.table.body[0].forEach(function (cell) {
                                        cell.fillColor = '#1b5e63';
                                        cell.color = '#ffffff';
                                        cell.bold = true;
                                        cell.fontSize = 8.5;
                                        cell.margin = [4, 5, 4, 5];
                                    });

                                    for (let r = 1; r < tableNode.table.body.length; r++) {
                                        const isEven = r % 2 === 0;
                                        tableNode.table.body[r].forEach(function (cell, cIdx) {
                                            cell.fillColor = isEven ? '#f8fafc' : '#ffffff';
                                            cell.margin = [4, 4, 4, 4];
                                            if (cIdx === 0) cell.alignment = 'center';
                                        });
                                    }

                                    tableNode.layout = {
                                        hLineWidth: function (i, node) {
                                            return (i === 0 || i === 1 || i === node.table.body.length) ? 0.8 : 0.4;
                                        },
                                        vLineWidth: function () { return 0; },
                                        hLineColor: function (i) { return i <= 1 ? '#1b5e63' : '#cbd5e1'; },
                                        paddingLeft: function () { return 4; },
                                        paddingRight: function () { return 4; }
                                    };
                                }

                                // Footer halaman
                                doc.footer = function (currentPage, pageCount) {
                                    return {
                                        columns: [
                                            { text: "SIMS — Rumah Qur'an Qurthuba", fontSize: 7.5, color: '#94a3b8', margin: [28, 8, 0, 0] },
                                            { text: 'Halaman ' + currentPage + ' dari ' + pageCount, fontSize: 7.5, color: '#64748b', alignment: 'right', margin: [0, 8, 28, 0] }
                                        ]
                                    };
                                };
                            }
                        },
                            {
                                extend: 'print',
                                text: '<i class="fa-solid fa-print me-1"></i> Cetak',
                                className: 'btn-outline-dark bg-white btn-sm rounded-2 px-3 fw-semibold',
                                title: '',
                                exportOptions: cleanExportOptions,
                                customize: function (win) {
                                    $(win.document.body).css({ 'font-family': 'Arial, sans-serif', 'font-size': '11px', 'color': '#0f172a', 'padding': '16px' });
                                    $(win.document.body).prepend(
                                        '<div style="text-align:center;margin-bottom:14px;padding-bottom:8px;border-bottom:2px solid #1b5e63;">' +
                                        '<div style="font-size:16px;font-weight:800;color:#163c3e;">RUMAH QUR\'AN QURTHUBA</div>' +
                                        '<div style="font-size:10px;color:#64748b;">Yayasan Islamic Qurthuba Bandung • Rancaekek, Kab. Bandung</div>' +
                                        '<div style="font-size:13px;font-weight:700;margin-top:6px;">' + h3Title + '</div>' +
                                        '<div style="font-size:10px;color:#475569;">Dicetak: ' + tglIndo + '</div>' +
                                        '</div>'
                                    );
                                    $(win.document.body).find('table').addClass('table table-bordered table-sm').css({ 'width': '100%', 'font-size': '10.5px' });
                                    $(win.document.body).find('table thead th').css({ 'background-color': '#1b5e63', 'color': '#fff' });
                                }
                            }
                        ]
                    },
                    pageLength: 15,
                    language: {
                        search: "Cari:",
                        info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                        zeroRecords: "Data tidak ditemukan",
                        paginate: { next: "&raquo;", previous: "&laquo;" }
                    }
                });
            }
        });
    }
});
