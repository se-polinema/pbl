<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1a1a1a; line-height: 1.5; }
    .page { padding: 24px 32px; }
    h1 { font-size: 16px; font-weight: bold; color: #1e3a5f; margin-bottom: 2px; }
    h2 { font-size: 13px; font-weight: bold; color: #1e3a5f; margin: 16px 0 6px; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
    .meta { font-size: 10px; color: #64748b; margin-bottom: 16px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    th { background: #1e3a5f; color: #fff; padding: 6px 8px; text-align: left; font-size: 10px; }
    td { padding: 5px 8px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
    tr:nth-child(even) td { background: #f8fafc; }
    .score { text-align: right; font-weight: bold; }
    .badge-pass { color: #16a34a; font-weight: bold; }
    .badge-fail { color: #dc2626; font-weight: bold; }
    .section-box { background: #f1f5f9; border-left: 3px solid #1e3a5f; padding: 8px 12px; margin-bottom: 12px; }
    .footer { font-size: 9px; color: #94a3b8; text-align: right; margin-top: 20px; border-top: 1px solid #e2e8f0; padding-top: 6px; }
</style>
</head>
<body>
<div class="page">

    <h1>Laporan OBE — {{ $block->name }}</h1>
    <p class="meta">
        Program Studi: {{ $block->studyProgram->name ?? '-' }}
        &nbsp;|&nbsp;
        Semester: {{ $block->academicTerm->name ?? '-' }}
        &nbsp;|&nbsp;
        Dibuat: {{ now()->format('d M Y H:i') }}
        @if($report->finalized_at)
            &nbsp;|&nbsp; Difinalisasi: {{ $report->finalized_at->format('d M Y H:i') }}
        @endif
    </p>

    <!-- CPMK Attainment Summary -->
    <h2>1. Capaian CPMK</h2>
    @php $cpmkSummary = $report->cpmk_summary ?? []; @endphp
    @if(count($cpmkSummary))
    <table>
        <thead>
            <tr>
                <th>Kode CPMK</th>
                <th>Deskripsi CPMK</th>
                <th style="text-align:right">Rata-rata Skor</th>
                <th style="text-align:right">Jumlah Tim</th>
                <th style="text-align:right">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($cpmkSummary as $row)
            <tr>
                <td>{{ $row['code'] ?? '-' }}</td>
                <td>{{ $row['description'] ?? '-' }}</td>
                <td class="score">{{ number_format($row['avg_score'] ?? 0, 2) }}</td>
                <td class="score">{{ $row['teams_count'] ?? 0 }}</td>
                <td class="score">
                    @if(($row['avg_score'] ?? 0) >= 70)
                        <span class="badge-pass">Lulus</span>
                    @else
                        <span class="badge-fail">Tidak Lulus</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
        <p class="meta">Belum ada data capaian CPMK.</p>
    @endif

    <!-- CPL Attainment Summary -->
    <h2>2. Capaian CPL</h2>
    @php $cplSummary = $report->cpl_summary ?? []; @endphp
    @if(count($cplSummary))
    <table>
        <thead>
            <tr>
                <th>Kode CPL</th>
                <th>Deskripsi CPL</th>
                <th style="text-align:right">Rata-rata Skor</th>
                <th style="text-align:right">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($cplSummary as $row)
            <tr>
                <td>{{ $row['code'] ?? '-' }}</td>
                <td>{{ $row['description'] ?? '-' }}</td>
                <td class="score">{{ number_format($row['avg_score'] ?? 0, 2) }}</td>
                <td class="score">
                    @if(($row['avg_score'] ?? 0) >= 70)
                        <span class="badge-pass">Lulus</span>
                    @else
                        <span class="badge-fail">Tidak Lulus</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
        <p class="meta">Belum ada data capaian CPL.</p>
    @endif

    <!-- Evaluasi Pengajaran -->
    <h2>3. Evaluasi Pengajaran</h2>
    @php $evalSummary = $report->eval_summary ?? []; @endphp
    @if(count($evalSummary))
    <div class="section-box">
        <p><strong>Rata-rata evaluasi blok:</strong> {{ number_format($evalSummary['block_avg'] ?? 0, 2) }}
           ({{ $evalSummary['block_count'] ?? 0 }} responden)</p>
        @if(!empty($evalSummary['lecturer_evals']))
        <br>
        <table>
            <thead>
                <tr><th>Dosen</th><th style="text-align:right">Skor Rata-rata</th><th style="text-align:right">Responden</th></tr>
            </thead>
            <tbody>
                @foreach($evalSummary['lecturer_evals'] as $le)
                <tr>
                    <td>{{ $le['name'] ?? '-' }}</td>
                    <td class="score">{{ number_format($le['avg_score'] ?? 0, 2) }}</td>
                    <td class="score">{{ $le['count'] ?? 0 }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>
    @else
        <p class="meta">Belum ada data evaluasi pengajaran.</p>
    @endif

    <!-- Rekomendasi -->
    <h2>4. Rekomendasi & Tindak Lanjut</h2>
    @if($report->improvement_actions)
        <div class="section-box">{{ $report->improvement_actions }}</div>
    @else
        <p class="meta">Belum ada catatan rekomendasi.</p>
    @endif

    <p class="footer">Dicetak oleh sistem PBL JTI Polinema · {{ now()->format('d/m/Y H:i') }}</p>
</div>
</body>
</html>
