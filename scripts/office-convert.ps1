# Konversi dokumen memakai Microsoft Office (Word, Excel, PowerPoint) lewat COM.
# Dipanggil oleh OfficeController. Exit code: 0 = sukses, 2 = Office tidak ada, 1 = gagal konversi.
param(
    [Parameter(Mandatory = $true)][string]$Tool,
    [Parameter(Mandatory = $true)][string]$In,
    [Parameter(Mandatory = $true)][string]$Out
)
$ErrorActionPreference = 'Stop'

function Release($o) { if ($o) { [void][System.Runtime.InteropServices.Marshal]::ReleaseComObject($o) } }

function New-App($progId, $name) {
    try { return New-Object -ComObject $progId }
    catch { [Console]::Error.WriteLine("Microsoft $name tidak ditemukan di laptop ini."); exit 2 }
}

try {
    switch ($Tool) {
        { $_ -in 'word-ke-pdf', 'html-ke-pdf', 'pdf-ke-word' } {
            $app = New-App 'Word.Application' 'Word'
            $app.Visible = $false
            $app.DisplayAlerts = 0
            try {
                # Open(FileName, ConfirmConversions, ReadOnly)
                $doc = $app.Documents.Open($In, $false, $true)
                if ($Tool -eq 'pdf-ke-word') { $doc.SaveAs2($Out, 16) }   # 16 = DOCX
                else { $doc.ExportAsFixedFormat($Out, 17) }               # 17 = PDF
                $doc.Close($false)
            } finally { $app.Quit(); Release $doc; Release $app }
        }
        'excel-ke-pdf' {
            $app = New-App 'Excel.Application' 'Excel'
            $app.Visible = $false
            $app.DisplayAlerts = $false
            try {
                # Open(FileName, UpdateLinks, ReadOnly)
                $wb = $app.Workbooks.Open($In, 0, $true)
                $wb.ExportAsFixedFormat(0, $Out)                          # 0 = PDF
                $wb.Close($false)
            } finally { $app.Quit(); Release $wb; Release $app }
        }
        'ppt-ke-pdf' {
            $app = New-App 'PowerPoint.Application' 'PowerPoint'
            try {
                # Open(FileName, ReadOnly, Untitled, WithWindow) -1 = true, 0 = false
                $pres = $app.Presentations.Open($In, -1, 0, 0)
                $pres.SaveAs($Out, 32)                                    # 32 = PDF
                $pres.Close()
            } finally { $app.Quit(); Release $pres; Release $app }
        }
        default { [Console]::Error.WriteLine("Alat tidak dikenal: $Tool"); exit 1 }
    }
} catch {
    [Console]::Error.WriteLine($_.Exception.Message)
    exit 1
}

if (-not (Test-Path $Out)) { [Console]::Error.WriteLine('File hasil tidak terbentuk.'); exit 1 }
exit 0
