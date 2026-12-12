(function () {
    'use strict';
    const config = window.adminWisataConfig;
    const tokenKey = 'admin_token';
    const maxImageBytes = 10 * 1024 * 1024;
    const allowedTypes = ['image/jpeg', 'image/png'];
    const $ = id => document.getElementById(id);
    const el = {
        form:$('destinationForm'), id:$('destinationId'), name:$('destinationName'), region:$('destinationRegion'), category:$('destinationCategory'),
        price:$('destinationPrice'), weekendPrice:$('destinationWeekendPrice'), parkingPrice:$('destinationParkingPrice'), days:$('destinationDays'), hours:$('destinationHours'), description:$('destinationDescription'), maps:$('destinationMaps'), googlePlaceId:$('destinationGooglePlaceId'),
        longitude:$('destinationLongitude'), latitude:$('destinationLatitude'), image:$('destinationImage'), upload:$('uploadZone'), preview:$('imagePreview'), emptyUpload:$('uploadEmpty'),
        imageUrl:$('destinationImageUrl'), filename:$('imageFilename'), imageFeedback:$('imageFeedback'), save:$('saveDestinationButton'), title:$('formTitle'), popup:$('wisataPopup'), popupTitle:$('wisataPopupTitle'),
        popupText:$('wisataPopupText'), popupPrimary:$('wisataPopupPrimary'), descriptionCount:$('descriptionCount')
    };
    let previewUrl='';
    let weekendPriceManuallyChanged=false;
    el.weekendPrice.addEventListener('input',()=>{weekendPriceManuallyChanged=true;});
    el.price.addEventListener('input',()=>{if(!weekendPriceManuallyChanged)el.weekendPrice.value=el.price.value;});
    if (new URLSearchParams(location.search).has('id')) el.form.dataset.apiMethod='PUT';
    function getToken(){try{return localStorage.getItem(tokenKey)||sessionStorage.getItem(tokenKey)||'';}catch(e){return ''}}
    const token=getToken();
    if(!token){location.replace(config.loginUrl);return;}
    function clearToken(){try{localStorage.removeItem(tokenKey);sessionStorage.removeItem(tokenKey);}catch(e){}document.cookie=tokenKey+'=; path=/; max-age=0; SameSite=Lax';}
    async function request(url,options){const response=await fetch(url,Object.assign({},options||{},{headers:Object.assign({Authorization:'Bearer '+token,Accept:'application/json'},options&&options.headers?options.headers:{})}));const payload=await response.json().catch(()=>{throw new Error('Respons server tidak dapat dibaca.');});if(response.status===401||response.status===403){clearToken();location.replace(config.loginUrl+'?status=401');throw new Error('Sesi admin berakhir. Silakan login kembali.');}if(!response.ok||payload.status==='error'){const error=new Error(payload.message||'Permintaan tidak dapat diproses.');error.status=response.status;throw error;}return payload;}
    function closePopup(){el.popup.classList.remove('is-visible');el.popup.setAttribute('aria-hidden','true');}
    function showPopup(message){el.popupTitle.textContent=el.id.value?'Gagal Memperbarui!':'Gagal di Simpan !';el.popupText.textContent=message|| (el.id.value?'Data wisata gagal diperbarui, silakan coba kembali.':'Wisata gagal ditambahkan ke daftar data wisata. Silakan coba kembali.');el.popupPrimary.textContent='Tutup';el.popupPrimary.onclick=closePopup;el.popup.classList.add('is-visible');el.popup.setAttribute('aria-hidden','false');}
    el.popup.addEventListener('click',e=>{if(e.target===el.popup)closePopup();});document.addEventListener('keydown',e=>{if(e.key==='Escape')closePopup();});
    function addOptions(select,items,placeholder){items.forEach(item=>{const option=document.createElement('option');option.value=String(item.id);option.textContent=item.name;select.appendChild(option);});select.options[0].textContent=placeholder;}
    function displaySelectLabel(select, text) {
        const raw = String(text || '').trim();
        if (select.id === 'destinationRegion') {
            const normalized = raw.replace(/^kabupaten\s+/i, '').replace(/,\s*jawa\s+barat$/i, '').trim().toLowerCase();
            if (normalized === 'majalengka') return 'Majalengka';
            if (normalized === 'kuningan') return 'Kuningan';
        }
        if (select.id === 'destinationCategory') {
            const normalized = raw.toLowerCase();
            if (normalized.includes('alam') || normalized.includes('pegunungan')) return 'Wisata Alam & pegunungan';
            if (normalized.includes('air') || normalized.includes('curug')) return 'Wisata Air & Curug';
            if (normalized.includes('buatan') || normalized.includes('kuliner')) return 'Wisata Buatan & Kuliner';
            if (normalized.includes('sejarah') || normalized.includes('budaya')) return 'Wisata Sejarah & Budaya';
        }
        return raw;
    }
    function syncCustomSelect(select) {
        const wrap = select._customDropdown;
        if (!wrap) return;
        const trigger = wrap.querySelector('.admin-select-trigger');
        const selected = select.options[select.selectedIndex];
        trigger.querySelector('.admin-select-label').textContent =
            select.value && selected ? displaySelectLabel(select, selected.textContent) :
            (select.id === 'destinationRegion' ? 'Pilih Wilayah' : 'Pilih Kategori');
        wrap.classList.toggle('is-invalid', select.classList.contains('is-invalid'));
        wrap.classList.toggle('has-value', Boolean(select.value));
    }
    function closeCustomSelect(wrap) {
        if (!wrap) return;
        wrap.classList.remove('is-open');
        const trigger = wrap.querySelector('.admin-select-trigger');
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
    }
    function enhanceCustomSelect(select) {
        if (select._customDropdown) return;
        const placeholder = select.id === 'destinationRegion' ? 'Pilih Wilayah' : 'Pilih Kategori';
        const wrap = document.createElement('div');
        wrap.className = 'admin-select-dropdown';
        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'admin-select-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.innerHTML = '<span class="admin-select-label"></span><span class="admin-select-caret" aria-hidden="true"></span>';
        const menu = document.createElement('div');
        menu.className = 'admin-select-menu';
        menu.setAttribute('role', 'listbox');
        menu.setAttribute('aria-label', placeholder);
        Array.from(select.options).forEach((option, index) => {
            if (!option.value) return;
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'admin-select-option';
            item.setAttribute('role', 'option');
            item.textContent = displaySelectLabel(select, option.textContent);
            item.addEventListener('click', () => {
                select.value = option.value;
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
                syncCustomSelect(select);
                closeCustomSelect(wrap);
                trigger.focus();
            });
            menu.appendChild(item);
        });
        wrap.append(trigger, menu);
        select.parentNode.insertBefore(wrap, select);
        select.classList.add('admin-select-source');
        select.removeAttribute('required'); // validasi wajib tetap dilakukan oleh validateForm()
        select._customDropdown = wrap;
        trigger.addEventListener('click', () => {
            const open = !wrap.classList.contains('is-open');
            document.querySelectorAll('.admin-select-dropdown.is-open').forEach(other => closeCustomSelect(other));
            if (open) {
                wrap.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
            } else closeCustomSelect(wrap);
        });
        trigger.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (!wrap.classList.contains('is-open')) {
                    wrap.classList.add('is-open');
                    trigger.setAttribute('aria-expanded', 'true');
                }
                const first = menu.querySelector('.admin-select-option');
                if (first) first.focus();
            } else if (event.key === 'Escape') closeCustomSelect(wrap);
        });
        menu.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                event.preventDefault();
                closeCustomSelect(wrap);
                trigger.focus();
            }
        });
        select.addEventListener('change', () => syncCustomSelect(select));
        syncCustomSelect(select);
    }
    document.addEventListener('click', event => {
        document.querySelectorAll('.admin-select-dropdown.is-open').forEach(wrap => {
            if (!wrap.contains(event.target)) closeCustomSelect(wrap);
        });
    });
    async function loadSelectOptions(){
        const [cats,regions]=await Promise.all([request(config.apiCategoriesUrl),request(config.apiRegionsUrl)]);
        addOptions(el.category,Array.isArray(cats.data)?cats.data:[],'Pilih Kategori');
        addOptions(el.region,Array.isArray(regions.data)?regions.data:[],'Pilih Wilayah');
        enhanceCustomSelect(el.region);
        enhanceCustomSelect(el.category);
    }
    function fieldFeedback(input,message){const field=input.closest('.admin-field');if(!field)return;input.classList.add('is-invalid');if(input._customDropdown)input._customDropdown.classList.add('is-invalid');const feedback=field.querySelector('.invalid-feedback');if(feedback&&message)feedback.textContent=message;}
    function clearField(input){input.classList.remove('is-invalid');if(input._customDropdown)input._customDropdown.classList.remove('is-invalid');}
    [el.name,el.region,el.category,el.price,el.weekendPrice,el.parkingPrice,el.maps,el.googlePlaceId,el.longitude,el.latitude].forEach(input=>input.addEventListener('input',()=>clearField(input)));
    [el.region,el.category].forEach(input=>input.addEventListener('change',()=>clearField(input)));
    el.description.addEventListener('input',()=>{el.descriptionCount.textContent=String(el.description.value.length);});
    function validateMaps(){const value=el.maps.value.trim();if(!value){fieldFeedback(el.maps,'Tautan Google maps wajib diisi.');return false;}let url;try{url=new URL(value);}catch(e){fieldFeedback(el.maps,'Format tautan Google Maps tidak valid. Periksa kembali tautan anda.');return false;}const host=url.hostname.toLowerCase();const validHost=host==='maps.google.com'||host==='google.com'||host.endsWith('.google.com')||host==='goo.gl'||host==='maps.app.goo.gl';const validPath=host==='maps.app.goo.gl'||host==='goo.gl'||host==='maps.google.com'||url.pathname.toLowerCase().includes('/maps');if(!['http:','https:'].includes(url.protocol)||!validHost||!validPath){fieldFeedback(el.maps,'Format tautan Google Maps tidak valid. Periksa kembali tautan anda.');return false;}clearField(el.maps);return true;}
    function validateGooglePlaceId(){const value=el.googlePlaceId.value.trim();if(value&&!/^[A-Za-z0-9_-]{1,255}$/.test(value)){fieldFeedback(el.googlePlaceId,'Google Place ID hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.');return false;}clearField(el.googlePlaceId);return true;}
    function validateCoordinate(input,label,min,max){const raw=input.value.trim();if(!raw){fieldFeedback(input,label+' wajib diisi.');return false;}const n=Number(raw);if(!Number.isFinite(n)||n<min||n>max){fieldFeedback(input,label+' harus antara '+min+' dan '+max+'.');return false;}clearField(input);return true;}
    function normalizeGooglePhotoLink(value){const raw=String(value||'').trim();if(!raw)return '';let url;try{url=new URL(raw);}catch(e){return null;}if(url.protocol!=='https:'||url.username||url.password||url.port&&url.port!=='443')return null;if(url.hostname==='drive.google.com'){let id=url.searchParams.get('id')||'';const match=url.pathname.match(/^\/file\/d\/([A-Za-z0-9_-]{10,200})(?:\/|$)/);if(!id&&match)id=match[1];if(!/^[A-Za-z0-9_-]{10,200}$/.test(id))return null;return `https://drive.google.com/thumbnail?id=${encodeURIComponent(id)}&sz=w1600`;}if(/^lh[0-9]+\.googleusercontent\.com$/.test(url.hostname)&&raw.length<=600)return raw;return null;}
    function validateImage(){const file=el.image.files[0];const link=el.imageUrl.value.trim();let message='';if(file&&link)message='Pilih file foto atau tautan Google, jangan keduanya.';else if(!file&&!link&&!el.id.value)message='Foto destinasi wajib diunggah atau tautannya diisi.';else if(link&&!normalizeGooglePhotoLink(link))message='Gunakan tautan file Google Drive atau URL gambar langsung Google Photos (lh*.googleusercontent.com).';else if(file&&!allowedTypes.includes(file.type))message='Format foto tidak didukung. Gunakan JPG, JPEG atau PNG.';else if(file&&file.size>maxImageBytes)message='Ukuran foto maksimal 10 MB';if(message){el.upload.classList.add('is-invalid');el.imageFeedback.textContent=message;el.imageFeedback.classList.add('is-visible');return false;}el.upload.classList.remove('is-invalid');el.imageFeedback.classList.remove('is-visible');return true;}
    function validateForm(){let valid=true;const required=[ [el.name,'Nama destinasi wisata wajib diisi.'],[el.region,'Silahkan pilih wilayah terlebih dahulu.'],[el.category,'Silahkan pilih kategori terlebih dahulu.'] ];
        required.forEach(([input,message])=>{if(!String(input.value||'').trim()){fieldFeedback(input,message);valid=false;}else clearField(input);});
        if(!validateMaps())valid=false;
        if(!validateGooglePlaceId())valid=false;
        if(!validateCoordinate(el.longitude,'Longitude',-180,180))valid=false;
        if(!validateCoordinate(el.latitude,'Latitude',-90,90))valid=false;
        if(!validateImage())valid=false;
        [[el.price,'Harga tiket masuk'],[el.weekendPrice,'Harga tiket masuk weekend'],[el.parkingPrice,'Harga tiket parkir']].forEach(([input,label])=>{if(input.value.trim()&&(Number(input.value)<0||!Number.isFinite(Number(input.value)))){fieldFeedback(input,label+' tidak valid.');valid=false;}else clearField(input);});
        return valid;
    }
    function setImagePreview(file){if(previewUrl)URL.revokeObjectURL(previewUrl);if(!file)return;previewUrl=URL.createObjectURL(file);el.preview.src=previewUrl;el.preview.classList.remove('d-none');el.emptyUpload.classList.remove('d-none');el.upload.classList.add('has-preview');el.filename.textContent=file.name;}
    function setExistingImage(filename){if(!filename)return;const value=String(filename).trim();el.preview.src=/^https:\/\/(?:drive\.google\.com|lh[0-9]+\.googleusercontent\.com)\//i.test(value)?value:config.uploadBaseUrl+value.replace(/^[/\\]+/,'').split('/').map(encodeURIComponent).join('/');el.preview.classList.remove('d-none');el.emptyUpload.classList.remove('d-none');el.upload.classList.add('has-preview');el.filename.textContent='';}
    el.image.addEventListener('change',()=>{const file=el.image.files[0];if(file)el.imageUrl.value='';const valid=validateImage();if(file&&valid){setImagePreview(file);}else if(file&&!valid){if(previewUrl){URL.revokeObjectURL(previewUrl);previewUrl='';}el.preview.removeAttribute('src');el.preview.classList.add('d-none');el.upload.classList.remove('has-preview');el.filename.textContent='';}});
    el.imageUrl.addEventListener('input',()=>{if(el.imageUrl.value.trim()){el.image.value='';if(previewUrl){URL.revokeObjectURL(previewUrl);previewUrl='';}const normalized=normalizeGooglePhotoLink(el.imageUrl.value);if(normalized){setExistingImage(normalized);}else{el.preview.removeAttribute('src');el.preview.classList.add('d-none');el.upload.classList.remove('has-preview');el.filename.textContent='';}}validateImage();});
    el.upload.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();el.image.click();}});
    ['dragenter','dragover'].forEach(name=>el.upload.addEventListener(name,e=>{e.preventDefault();el.upload.classList.add('has-preview');}));
    ['dragleave','drop'].forEach(name=>el.upload.addEventListener(name,e=>{e.preventDefault();if(name==='drop'&&e.dataTransfer.files.length){el.image.files=e.dataTransfer.files;el.image.dispatchEvent(new Event('change',{bubbles:true}));}else if(name==='dragleave'&&!el.preview.src){el.upload.classList.remove('has-preview');}}));
    function selectRelatedValue(select,candidates){for(const candidate of candidates){if(candidate===undefined||candidate===null||candidate==='')continue;const value=typeof candidate==='object'?(candidate.id??candidate.value??candidate.name??''):candidate;if(value==='')continue;const exact=Array.from(select.options).find(o=>String(o.value)===String(value));if(exact)return exact.value;const normalized=String(value).trim().toLocaleLowerCase('id');const match=Array.from(select.options).find(o=>o.value!==''&&o.textContent.trim().toLocaleLowerCase('id')===normalized);if(match)return match.value;}return '';}
    async function loadDestination(id){const payload=await request(config.apiDestinationsUrl+'?id='+encodeURIComponent(id));const items=Array.isArray(payload.data)?payload.data:[];const item=items.find(d=>String(d.id)===String(id));if(!item)throw new Error('Data wisata tidak ditemukan.');el.name.value=item.name||'';el.region.value=selectRelatedValue(el.region,[item.kabupaten_id,item.region_id,item.region_detail,item.region,item.kabupaten,item.nama_wilayah,item.wilayah,item.kabupaten_nama]);el.category.value=selectRelatedValue(el.category,[item.category_id,item.category_detail,item.category,item.category_name,item.nama_kategori]);syncCustomSelect(el.region);syncCustomSelect(el.category);el.price.value=item.weekday_price??item.price_weekday??item.price??'';el.weekendPrice.value=item.weekend_price??item.price_weekend??item.price??'';weekendPriceManuallyChanged=Number(el.weekendPrice.value||0)!==Number(el.price.value||0);el.parkingPrice.value=item.parking_price??'';el.days.value=item.operating_days||'';el.hours.value=item.operating_hours||'';el.description.value=item.description||'';el.descriptionCount.textContent=String(el.description.value.length);el.maps.value=item.maps_url||'';el.googlePlaceId.value=item.google_place_id||'';el.longitude.value=item.longitude??'';el.latitude.value=item.latitude??'';const image=String(item.image||'');if(normalizeGooglePhotoLink(image)){el.imageUrl.value=image;setExistingImage(normalizeGooglePhotoLink(image));}else setExistingImage(image);}
    el.form.addEventListener('submit',async e=>{e.preventDefault();if(!validateForm()){const first=el.form.querySelector('.is-invalid');if(first){if(first._customDropdown)first._customDropdown.querySelector('.admin-select-trigger').focus({preventScroll:false});else first.focus({preventScroll:false});}return;}el.save.disabled=true;el.save.innerHTML='<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span>Menyimpan...</span>';
        const formData=new FormData();formData.append('name',el.name.value.trim());formData.append('domisili',el.region.value);formData.append('category_id',el.category.value);formData.append('price',el.price.value.trim()||'0');formData.append('weekend_price',el.weekendPrice.value.trim()||el.price.value.trim()||'0');formData.append('parking_price',el.parkingPrice.value.trim()||'0');formData.append('description',el.description.value.trim());formData.append('operating_days',el.days.value.trim());formData.append('operating_hours',el.hours.value.trim());formData.append('maps_url',el.maps.value.trim());formData.append('google_place_id',el.googlePlaceId.value.trim());formData.append('longitude',el.longitude.value.trim());formData.append('latitude',el.latitude.value.trim());if(el.image.files[0])formData.append('image',el.image.files[0]);if(el.imageUrl.value.trim())formData.append('image_url',el.imageUrl.value.trim());
        const id=el.id.value;const url=id?config.apiDestinationsUrl+'?id='+encodeURIComponent(id):config.apiDestinationsUrl; if(id)formData.append('_method','PUT');
        try{await request(url,{method:'POST',body:formData});location.assign(config.listUrl+(id?'?saved=updated':'?saved=created'));}
        catch(error){const message=error.message||'Data wisata gagal disimpan.';if(/nama wisata|sudah terdaftar|duplikat/i.test(message))fieldFeedback(el.name,message);else if(/foto|format|10mb|unggah/i.test(message)){el.imageFeedback.textContent=message;el.imageFeedback.classList.add('is-visible');el.upload.classList.add('is-invalid');}else showPopup(message);}
        finally{el.save.disabled=false;el.save.innerHTML='<i class="bi bi-floppy"></i><span>'+(id?'Simpan perubahan':'Simpan data')+'</span>';}
    });
    (async function init(){try{await loadSelectOptions();if(el.id.value){el.title.textContent='Edit Data Wisata';el.save.querySelector('span').textContent='Simpan perubahan';document.title='Edit Data Wisata | Explore Majaku Admin';await loadDestination(el.id.value);}}catch(error){showPopup(error.message);el.save.disabled=true;}})();
    window.addEventListener('beforeunload',()=>{if(previewUrl)URL.revokeObjectURL(previewUrl);});
}());
