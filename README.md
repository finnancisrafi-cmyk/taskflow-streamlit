# TaskFlow — Streamlit
Port dari TaskFlow PHP/MySQL ke Python/Streamlit dan SQLite untuk demo workshop. Fitur: registrasi, login, logout, CRUD tugas per akun, prioritas, tenggat, filter, pencarian, statistik. Akun baru harus didaftarkan; data dari PHP tidak diimpor.

## Hosting
1. Buat repository GitHub bernama `taskflow-streamlit`.
2. Upload semua isi folder ini (app.py, storage.py, requirements.txt, README.md, .gitignore, dan opsional .streamlit/config.toml).
3. Buka https://share.streamlit.io/ dan masuk dengan akun GitHub.
4. Create app, pilih repository, branch main, main file app.py, lalu Deploy.

## Lokal
```
python -m pip install -r requirements.txt
python -m streamlit run app.py
```
Buka http://localhost:8501. Database dibuat otomatis. SQLite di Streamlit Cloud tidak dijamin bertahan saat reboot/redeploy. Gunakan database eksternal untuk produksi. Login tersimpan selama sesi Streamlit; refresh bisa meminta login ulang. Jangan gunakan kata sandi pribadi untuk demo publik.
