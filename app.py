import re
import sqlite3
from datetime import date
import streamlit as st
import storage as db

st.set_page_config(page_title='TaskFlow',page_icon='✅',layout='wide')
db.init()
PRIORITIES=['Rendah','Sedang','Tinggi']
STATUSES=['Belum','Sedang','Selesai']
if 'user' not in st.session_state: st.session_state.user=None

def notify(message):
    st.session_state.notice=message
    st.rerun()

if not st.session_state.user:
    _, mid, _ = st.columns([1,2,1])
    with mid:
        st.title('TaskFlow')
        st.caption('Sistem Manajemen Tugas Terstruktur & Praktis')
        a,b=st.tabs(['Masuk','Daftar'])
        with a:
            with st.form('login'):
                email=st.text_input('Email')
                pw=st.text_input('Password',type='password')
                if st.form_submit_button('Masuk ke TaskFlow',type='primary',use_container_width=True):
                    user=db.login(email,pw)
                    if user:
                        st.session_state.user=user; st.rerun()
                    else: st.error('Email atau password salah.')
        with b:
            with st.form('register'):
                name=st.text_input('Nama lengkap')
                email=st.text_input('Email')
                pw=st.text_input('Password (minimal 8 karakter)',type='password')
                if st.form_submit_button('Daftar akun',type='primary',use_container_width=True):
                    if not name.strip() or not re.fullmatch(r'[^\s@]+@[^\s@]+\.[^\s@]+',email.strip()) or len(pw)<8:
                        st.error('Isi nama, email yang valid dan password minimal 8 karakter.')
                    else:
                        try:
                            db.register(name,email,pw)
                            st.success('Registrasi berhasil! Silakan masuk pada tab Masuk.')
                        except sqlite3.IntegrityError: st.error('Email sudah terdaftar!')
        st.caption('Versi demo workshop. Jangan gunakan kata sandi dari akun lain.')
    st.stop()

user=st.session_state.user; uid=user['id']
a,b=st.columns([5,1])
with a:
    st.title('TaskFlow')
    st.write('Halo, '+user['name'])
with b:
    if st.button('Keluar',use_container_width=True):
        st.session_state.clear(); st.rerun()
if 'notice' in st.session_state: st.success(st.session_state.pop('notice'))
all_tasks=db.tasks(uid)
for col,label,val in zip(st.columns(4),['Total Tugas']+STATUSES,[len(all_tasks)]+[sum(t['status']==s for t in all_tasks) for s in STATUSES]):
    col.metric(label,val,border=True)

@st.dialog('Tambah / Edit Tugas')
def task_editor(task=None):
    t=task or {}
    with st.form('task_form'):
        title=st.text_input('Judul Tugas',value=t.get('title',''),max_chars=255)
        desc=st.text_area('Deskripsi',value=t.get('description',''))
        priority=st.selectbox('Prioritas',PRIORITIES,index=PRIORITIES.index(t.get('priority','Sedang')))
        due=st.date_input('Tenggat Waktu',value=date.fromisoformat(t['due_date']) if task else date.today())
        status=st.selectbox('Status',STATUSES,index=STATUSES.index(t.get('status','Belum')))
        if st.form_submit_button('Simpan Tugas',type='primary'):
            if not title.strip(): st.error('Judul tugas tidak boleh kosong.')
            else:
                db.save(uid,title,desc,priority,due,status,t.get('id'))
                notify('Tugas berhasil diperbarui!' if task else 'Tugas berhasil ditambahkan!')

@st.dialog('Hapus Tugas')
def confirm_delete(task):
    st.write('Yakin ingin menghapus tugas ini?')
    st.text(task['title'])
    if st.button('Ya, hapus',type='primary'):
        db.delete(uid,task['id']); notify('Tugas berhasil dihapus!')

a,b,c,d=st.columns([3,2,2,2],vertical_alignment='bottom')
search=a.text_input('Cari tugas',placeholder='Judul atau deskripsi')
status=b.selectbox('Status',['Semua Status']+STATUSES)
priority=c.selectbox('Prioritas',['Semua Prioritas']+PRIORITIES)
if d.button('＋ Tambah Tugas',type='primary',use_container_width=True): task_editor()
rows=db.tasks(uid,search,'' if status=='Semua Status' else status,'' if priority=='Semua Prioritas' else priority)
st.subheader('Daftar Tugas Anda')
st.caption(f'{len(rows)} tugas ditemukan')
if not rows: st.info('Belum ada tugas ditemukan.')
for t in rows:
    with st.container(border=True):
        a,b,c,d,e,f=st.columns([4,1.3,1.5,1.3,1,1],vertical_alignment='center')
        a.text(t['title']); a.caption(t['description'])
        b.caption('Prioritas'); b.write(t['priority'])
        c.caption('Tenggat'); c.write(t['due_date'])
        d.caption('Status'); d.write(t['status'])
        if e.button('Edit',key=f"edit_{t['id']}"): task_editor(t)
        if f.button('Hapus',key=f"delete_{t['id']}"): confirm_delete(t)
