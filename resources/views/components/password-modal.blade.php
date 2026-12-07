@once
    <div class="modal-overlay" id="pwOverlay"></div>

    <div class="kontrak-modal pw-modal" id="pwModal" role="dialog" aria-modal="true" aria-labelledby="pwModalTitle"
        aria-hidden="true">
        <div class="kontrak-modal-head">
            <h2 id="pwModalTitle" style="display:flex;align-items:center;gap:10px">
                <svg viewBox="0 0 24 24" style="width:19px;height:19px">
                    <rect x="4" y="11" width="16" height="10" rx="2.5" />
                    <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                </svg>
                <span>Ubah Password</span>
            </h2>
            <button type="button" class="outline-btn kontrak-modal-close" id="pwClose">&times;</button>
        </div>

        <form id="pwForm" method="POST" action="{{ route('password.ubah') }}">
            @csrf
            <div class="form-alert-error" id="pwError" role="alert" hidden></div>

            <div class="kontrak-modal-grid" style="grid-template-columns: 1fr">
                <div class="kontrak-field">
                    <label for="pwLama">Password Lama</label>
                    <input type="password" id="pwLama" name="password_lama" placeholder="Masukkan password saat ini"
                        required autocomplete="current-password">
                </div>

                <div class="kontrak-field">
                    <label for="pwBaru">Password Baru</label>
                    <input type="password" id="pwBaru" name="password_baru" placeholder="Minimal 8 karakter"
                        minlength="8" required autocomplete="new-password">
                </div>

                <div class="kontrak-field">
                    <label for="pwKonf">Konfirmasi Password Baru</label>
                    <input type="password" id="pwKonf" name="password_baru_confirmation"
                        placeholder="Ulangi password baru" minlength="8" required autocomplete="new-password">
                </div>
            </div>

            <div class="kontrak-modal-footer">
                <button type="button" class="outline-btn" id="pwCancel">Batal</button>
                <button type="submit" class="dark-pill-btn" id="pwSubmit">Simpan Password</button>
            </div>
        </form>
    </div>

    <script>
        (function() {
            const modal = document.getElementById('pwModal');
            const overlay = document.getElementById('pwOverlay');
            const form = document.getElementById('pwForm');
            const errBox = document.getElementById('pwError');
            const btnSave = document.getElementById('pwSubmit');
            const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '{{ csrf_token() }}';

            function bukaPwModal() {
                form.reset();
                errBox.hidden = true;
                errBox.textContent = '';
                modal.classList.add('open');
                overlay.classList.add('open');
                modal.setAttribute('aria-hidden', 'false');
                setTimeout(() => document.getElementById('pwLama')?.focus(), 120);
            }

            function tutupPwModal() {
                modal.classList.remove('open');
                overlay.classList.remove('open');
                modal.setAttribute('aria-hidden', 'true');
            }

            document.addEventListener('click', e => {
                if (e.target.closest('[data-open-password-modal]')) {
                    document.querySelector('.sidebar-bottom')?.classList.remove('drawer-open');
                    bukaPwModal();
                }
            });

            document.getElementById('pwClose')?.addEventListener('click', tutupPwModal);
            document.getElementById('pwCancel')?.addEventListener('click', tutupPwModal);
            overlay.addEventListener('click', tutupPwModal);
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape' && modal.classList.contains('open')) tutupPwModal();
            });

            form.addEventListener('submit', async e => {
                e.preventDefault();
                errBox.hidden = true;

                const lama = document.getElementById('pwLama').value;
                const baru = document.getElementById('pwBaru').value;
                const konf = document.getElementById('pwKonf').value;

                if (baru !== konf) {
                    errBox.textContent = 'Konfirmasi password baru tidak sama.';
                    errBox.hidden = false;
                    return;
                }

                btnSave.disabled = true;
                btnSave.textContent = 'Menyimpan...';

                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            password_lama: lama,
                            password_baru: baru,
                            password_baru_confirmation: konf
                        })
                    });

                    const json = await res.json().catch(() => ({}));

                    if (!res.ok) {
                        const firstErr = json.errors ? Object.values(json.errors).flat()[0] : null;
                        throw new Error(firstErr || json.message || 'Gagal mengubah password.');
                    }

                    tutupPwModal();
                    if (typeof popup === 'function') {
                        popup({
                            jenis: 'sukses',
                            judul: 'Password Diperbarui',
                            pesan: json.message || 'Password berhasil diubah.'
                        });
                    } else {
                        alert(json.message || 'Password berhasil diubah.');
                    }
                } catch (err) {
                    errBox.textContent = err.message;
                    errBox.hidden = false;
                } finally {
                    btnSave.disabled = false;
                    btnSave.textContent = 'Simpan Password';
                }
            });
        })();
    </script>
@endonce
