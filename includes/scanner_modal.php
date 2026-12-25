<!-- Modal Scanner Barcode/QR (reusable) -->
<div class="modal fade" id="modalScanner" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title"><i class="fa-solid fa-barcode"></i> Scan Nomor Seri / Barcode</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <div id="scannerView" style="width:100%;min-height:250px;border-radius:10px;overflow:hidden;"></div>
                <p id="scannerStatus" class="text-muted small mt-2 mb-0">Mengaktifkan kamera...</p>
                <hr>
                <p class="small text-muted mb-1">Atau ketik manual nomor seri:</p>
                <div class="input-group">
                    <input type="text" id="scannerManualInput" class="form-control" placeholder="Ketik nomor seri...">
                    <button type="button" class="btn btn-outline-primary" id="scannerManualBtn">Gunakan</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script src="<?= asset_url('/assets/js/scanner.js') ?>"></script>
