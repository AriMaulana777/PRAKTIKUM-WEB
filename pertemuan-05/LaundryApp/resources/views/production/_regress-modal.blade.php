{{-- Modal catatan wajib saat memundurkan status. Dipakai papan produksi dan halaman detail. --}}
<div class="modal fade" id="regressModal" tabindex="-1" aria-labelledby="regressModalTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="#" id="regressForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h6" id="regressModalTitle">Kembalikan ke tahap sebelumnya</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="small text-secondary mb-2" id="regressInfo"></p>
                <label class="form-label small" for="regressNote">Catatan (wajib)</label>
                <textarea name="note" id="regressNote" rows="3" required maxlength="500" class="form-control"
                          placeholder="Contoh: noda belum hilang, cuci ulang."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm">Kembalikan</button>
            </div>
        </form>
    </div>
</div>
<script>
    // Isi tujuan form dari tombol pemicu (data-action, data-info) setiap kali modal dibuka.
    document.addEventListener('show.bs.modal', function (event) {
        if (event.target.id !== 'regressModal' || !event.relatedTarget) return;
        document.getElementById('regressForm').action = event.relatedTarget.dataset.action;
        document.getElementById('regressInfo').textContent = event.relatedTarget.dataset.info || '';
        document.getElementById('regressNote').value = '';
    });
</script>
