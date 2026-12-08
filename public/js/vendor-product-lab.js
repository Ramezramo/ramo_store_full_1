(() => {
  'use strict';
  const $ = id => document.getElementById(id);
  const lab = $('lab');
  const fields = [...lab.querySelectorAll('[data-field]')];
  const modes = [...lab.querySelectorAll('[data-mode]')];
  const json = x => JSON.stringify(x, null, 2);
  const money = value => Number(value).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
  const node = (tag, text, cls) => {
    const el = document.createElement(tag);
    if (text != null) el.textContent = text;
    if (cls) el.className = cls;
    return el;
  };
  const button = (caption, action, cls) => {
    const btn = node('button', caption, cls);
    btn.onclick = action;
    return btn;
  };
  const row = (size = 'M', regular = 200, stock = 10) => ({
    size, regular, sale:'', stock, model:'', status:'publish', availability:'instock'
  });
  const group = (name, code, sizes = ['M','L'], axis = 'Color') => ({
    name, code, axis, sale:'', rows:sizes.map((s,i) => row(s,200 + i*25,10 - i))
  });
  const sample = () => ({
    fields:{name:'Classic cotton tee', sku:'LAB-TEE', product_type:'physical', status:'draft', unit:'piece',
      unit_amount:1, discount_percentage:10, minimum_order_qty:1, max_orders_per_person:0,
      button_mode:'both', categories:[]},
    simple:false, single:row('Default',100), groups:[group('Navy','#223755'),group('Sand','#D6BE99')]
  });
  const grid = (axis, count, sizes) => Array.from({length:count}, (_,i) => {
    const g = group(axis+' '+(i+1), '#'+((0x223755+i*92831)%0x1000000).toString(16).padStart(6,'0'), [], axis);
    g.rows = Array.from({length:sizes}, (_,j) => row('S'+(j+1),100+i*10+j,5));
    return g;
  });
  const cases = [
    ['Color × size', true, () => {}],
    ['Simple product', true, d => { d.simple = true; d.fields.discount_percentage = 0; }],
    ['Color only', true, d => d.groups.forEach(g => g.rows = [row('Default')])],
    ['RAM × storage', true, d => {
      d.fields.name='Laptop'; d.groups=['8 GB','16 GB'].map(n => group(n,'#999999',['256 GB','512 GB'],'RAM'));
    }],
    ['Mixed Color + RAM', false, d => { d.groups[1].axis='RAM'; d.groups[1].name='8 GB'; }],
    ['Missing size on one group', false, d => d.groups[1].rows=[row('Default')]],
    ['Duplicate size', false, d => d.groups[0].rows.push(row('M'))],
    ['Global vs. size sale', true, d => { d.fields.discount_percentage=25; d.groups[0].rows[0].sale=50; }],
    ['Group vs. size sale', true, d => { d.fields.discount_percentage=0; d.groups[0].sale=150; d.groups[0].rows[0].sale=125; }],
    ['Sale above regular price', false, d => { d.fields.discount_percentage=0; d.groups[0].rows[0].sale=999; }],
    ['Zero variation price', false, d => d.groups[0].rows[0].regular=0],
    ['Negative stock', false, d => d.groups[0].rows[0].stock=-1],
    ['Discount over limit', false, d => d.fields.discount_percentage=81],
    ['Maximum discount · 80.99%', true, d => d.fields.discount_percentage=80.99],
    ['Minimum above maximum', false, d => { d.fields.minimum_order_qty=10; d.fields.max_orders_per_person=2; }],
    ['Draft, sold out & backorder', true, d => {
      d.groups[0].rows[0].status='draft';
      Object.assign(d.groups[0].rows[1], {availability:'outofstock',stock:0});
      Object.assign(d.groups[1].rows[1], {availability:'onbackorder',stock:0});
    }],
    ['Stock overflow', false, d => d.groups[0].rows[0].stock=2147483647],
    ['Invalid thumbnail URL', false, d => d.fields.thumbnail_url='http://localhost/image.jpg'],
    ['Over 500 variations', false, d => d.groups=grid('Color',11,46)],
    ['Duplicate customer choices', false, d => d.groups[1]=structuredClone(d.groups[0])],
    ['Zero stock status', true, d => { d.simple=true; d.single.stock=0; }],
    ['Zero sale clears sale flag', true, d => { d.simple=true; d.fields.discount_percentage=0; d.single.sale=0; }],
    ['Simple sale price flag', true, d => { d.simple=true; d.fields.discount_percentage=0; d.single.sale=75; }],
    ['Size zero', true, d => d.groups.forEach(g => g.rows=[row('0',100)])],
    ['Tiny discounted price', false, d => { d.simple=true; d.single.regular=0.01; d.fields.discount_percentage=80.99; }],
  ];
  const preset = i => { const d=sample(); cases[i][2](d); return d; };
  cases.forEach(([name],i) => $('scenario').add(new Option(name,i)));
  $('scenario').add(new Option('Custom inputs','custom',false,false));
  $('scenario').lastElementChild.disabled=true;
  const actions = {create:'add',update:'update',section:'section',bulk:'bulk price'};
  const maps = {regular:'price_map',sale:'sale_price_map',stock:'stock',status:'status_map',
    availability:'stock_status_map',model:'model_number_map',id:'existing_variations'};
  let mode='create', draft=sample(), lastAdd=null, raw=false, busy=false, page=0;
  const history=[];
  const perPage=5;
  function fromPayload(payload) {
    const d=sample();
    const {colors, has_variations, regular_price, sale_price, stock_quantity, stock_status, variation_status, ...base}=payload;
    d.fields={...d.fields,...base};
    d.simple=!has_variations;
    d.single={...row('Default'),regular:regular_price,sale:sale_price,stock:stock_quantity,availability:stock_status,status:variation_status};
    d.groups=(colors || []).map(c => ({
      name:c.name, code:c.color_code || '#999999', axis:c.type==='color'?'Color':c.attribute_name, sale:c.sale_price || '',
      rows:c.sizes.map(size => {
        const r=row(size);
        for(const [key,map] of Object.entries(maps)) if(c[map]?.[size]!=null) r[key]=c[map][size];
        return r;
      })
    }));
    return d;
  }
  function payload(d, operation, source) {
    if(operation==='bulk') return {action:$('bulk-action').value,value:$('bulk-value').value};
    const data={...d.fields,has_variations:!d.simple};
    if(d.simple) {
      const r=d.single;
      Object.assign(data,{regular_price:r.regular,sale_price:r.sale,stock_quantity:r.stock,
        stock_status:r.availability,variation_status:r.status});
    } else {
      data.colors=d.groups.map(g => {
        const color=g.axis==='Color';
        const entry={type:color?'color':'attribute',name:g.name,sizes:g.rows.map(r=>r.size),sale_price:g.sale};
        if(color) entry.color_code=g.code;
        else entry.attribute_name=g.axis;
        for(const [key,map] of Object.entries(maps)) {
          if(key==='id' && (!source || source==='last' || operation==='create')) continue;
          const pairs=g.rows.filter(r=>r[key]!=null && r[key]!=='').map(r=>[r.size,r[key]]);
          if(pairs.length) entry[map]=Object.fromEntries(pairs);
        }
        return entry;
      });
    }
    if(operation!=='section') return data;
    const section=$('section').value;
    const keys={
      basic:'name status sku brand_id product_type unit unit_amount description short_description',
      pricing:'discount_percentage minimum_order_qty max_orders_per_person',
      variations:'has_variations colors regular_price sale_price stock_quantity stock_status variation_status discount_percentage',
      categories:'categories',images:'thumbnail_url', tags:'tags_input', related:'related_ids',
      translations:'translations',attributes:'prod_attributes',whatsapp:'whatsapp_available whatsapp_number',
      coupon:'coupon_id', var_images:'variation_id new_image_urls'
    };
    const out={_section:section};
    for(const key of keys[section].split(' ')) if(key in data) out[key]=data[key];
    if(section==='coupon') out.coupon_id=0;
    if(section==='var_images') {
      out.variation_id=d.groups[0]?.rows[0]?.id ?? null;
      out.new_image_urls='';
    }
    if(section==='translations') out.translations ??= [{locale:'ar',name:'منتج تجريبي'}];
    if(section==='attributes') out.prod_attributes ??= [{name:'Fabric',values:'Cotton, Linen'}];
    if(section==='whatsapp') {out.whatsapp_available ??= true; out.whatsapp_number ??= '01000000000';}
    return out;
  }
  const current = () => payload(draft,mode,$('source').value);
  function syncJson() {
    if(!raw && $('raw').open) $('json').value=json(current());
  }
  function edited() {
    $('scenario').value='custom';
    syncJson();
  }
  function field(label, obj, key, choices) {
    const wrap=node('label',label);
    const input=node(choices?'select':'input');
    if(choices) choices.forEach(v=>input.add(new Option(v,v)));
    input.value=obj[key] ?? '';
    if(['regular','sale','stock'].includes(key)) input.inputMode='decimal';
    input.oninput=()=>{obj[key]=input.value; edited();};
    wrap.append(input);
    return wrap;
  }
  function renderRow(r,g) {
    const wrap=node('div',null,'lab-row'+(g?'':' simple'));
    if(g) wrap.append(field('Size',r,'size'));
    wrap.append(field('Regular',r,'regular'),field('Sale',r,'sale'),field('Stock',r,'stock'));
    if(g) {
      const del=button('×',()=>{g.rows.splice(g.rows.indexOf(r),1); changedRows();},'lab-remove');
      del.setAttribute('aria-label','Remove size '+r.size);
      wrap.append(del);
    }
    const details=node('details'), body=node('div',null,'lab-grid');
    details.append(node('summary',g?'Availability & model':'Availability'),body);
    body.append(field('Stock status',r,'availability',['instock','outofstock','onbackorder']),field('Status',r,'status',['publish','draft']));
    if(g) body.append(field('Model no.',r,'model'));
    wrap.append(details);
    return wrap;
  }
  function changedRows(){edited(); renderRows();}
  function renderRows() {
    const rows=$('rows');
    rows.replaceChildren();
    $('tools').hidden=draft.simple;
    const total=draft.groups.reduce((sum,g)=>sum+g.rows.length,0);
    $('count').textContent=draft.simple?'Price & stock':total+' variations';
    if(draft.simple) {rows.append(renderRow(draft.single));return;}
    page=Math.min(page,Math.max(0,Math.ceil(draft.groups.length/perPage)-1));
    if(draft.groups.length>perPage) {
      const pager=node('div',null,'lab-actions');
      const prev=button('Previous',()=>{page--;renderRows();}), next=button('Next',()=>{page++;renderRows();});
      prev.disabled=!page; next.disabled=(page+1)*perPage>=draft.groups.length;
      pager.append(prev,node('small','Groups '+(page*perPage+1)+'–'+Math.min((page+1)*perPage,draft.groups.length)+' of '+draft.groups.length),next);
      rows.append(pager);
    }
    draft.groups.slice(page*perPage,(page+1)*perPage).forEach(g=>{
      const section=node('div',null,'lab-group'), top=node('div',null,'lab-group-top');
      const axis=field('Option name',g,'axis');
      const del=button('Remove',()=>{draft.groups.splice(draft.groups.indexOf(g),1);changedRows();});
      const third=field('Hex code',g,'code');
      third.hidden=g.axis!=='Color';
      axis.lastChild.addEventListener('input',()=>third.hidden=g.axis!=='Color');
      top.append(axis,field('Value',g,'name'),third,del);
      section.append(top);
      g.rows.forEach(r=>section.append(renderRow(r,g)));
      const line=node('div',null,'lab-actions');
      line.append(button('+ Size',()=>{
        let n=g.rows.length+1;
        while(g.rows.some(r=>r.size==='S'+n)) n++;
        g.rows.push(row('S'+n));changedRows();
      }),button('Duplicate group',()=>{
        const copy=structuredClone(g);
        copy.rows.forEach(r=>delete r.id);
        draft.groups.splice(draft.groups.indexOf(g)+1,0,copy);changedRows();
      }),field('Group sale',g,'sale'));
      section.append(line); rows.append(section);
    });
    rows.append(node('small','Use “Default” for a group without sizes. All prices are in EGP.'));
  }
  function render() {
    fields.forEach(input=>{
      const value=draft.fields[input.dataset.field];
      if(input.multiple) [...input.options].forEach(o=>o.selected=(value||[]).map(String).includes(o.value));
      else input.value=value ?? '';
    });
    $('kind').value=draft.simple?'simple':'variable';
    page=0;renderRows();syncJson();
  }
  fields.forEach(input=>input.oninput=()=>{
    draft.fields[input.dataset.field]=input.multiple?[...input.selectedOptions].map(o=>o.value):input.value;
    edited();
  });
  function setRaw(on) {
    raw=on;
    $('json').readOnly=!on;
    $('override').textContent=on?'Discard JSON edits':'Edit JSON';
    $('raw').querySelector('summary').textContent=on?'Request JSON · using edited JSON':'Request JSON';
    if(on) {$('raw').open=true; $('json').focus();}
    else syncJson();
    for(const el of [$('builder'),$('bulk-fields'),$('presets'),$('section-fields')]) el.inert=on;
  }
  function changeMode(next) {
    mode=next;
    modes.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.mode===mode)));
    $('source').hidden=mode==='create';
    $('run-again').textContent=$('run').lastElementChild.textContent='Test '+actions[mode];
    $('section-fields').hidden=mode!=='section';
    $('bulk-fields').hidden=mode!=='bulk';
    const section=mode==='section'?$('section').value:'';
    const advanced=['translations','attributes','whatsapp','coupon','var_images'].includes(section);
    $('builder').hidden=mode==='bulk'||advanced;
    $('presets').hidden=mode==='bulk'||advanced;
    $('basic').hidden=!!section && section!=='basic';
    $('pricing').hidden=!!section && !['pricing','variations'].includes(section);
    $('variant-builder').hidden=!!section && section!=='variations';
    $('extras').hidden=!!section && !['categories','images','tags','related','basic'].includes(section);
    $('extras').open=!!section && !$('extras').hidden;
    const used=section?Object.keys(current()):null;
    fields.forEach(el=>el.parentElement.hidden=!!used&&!used.includes(el.dataset.field));
    setRaw(false);
    if(advanced) {$('raw').open=true;syncJson();}
  }
  modes.forEach(b=>b.onclick=()=>{if(!busy) changeMode(b.dataset.mode);});
  $('section').onchange=()=>changeMode(mode);
  $('scenario').onchange=()=>{
    draft=preset(Number($('scenario').value));
    if(draft.fields.thumbnail_url) $('extras').open=true;
    render();
  };
  $('reset').onclick=()=>{
    if(busy) return;
    $('source').value=''; $('scenario').value='0'; $('bulk-action').value='set_discount';$('bulk-value').value=20;
    $('section').value='variations';draft=sample(); changeMode(mode);render();
  };
  $('kind').onchange=()=>{draft.simple=$('kind').value==='simple';changedRows();};
  $('add-group').onclick=()=>{
    draft.groups.push(group('Option '+(draft.groups.length+1),'#999999',['M'],draft.groups[0]?.axis||'Color'));
    page=Math.floor((draft.groups.length-1)/perPage); changedRows();
  };
  $('generate').onclick=()=>{$('generator').hidden=!$('generator').hidden;};
  $('fill').onclick=()=>{$('filler').hidden=!$('filler').hidden;};
  $('make').onclick=()=>{
    const counts=[$('groups').value,$('sizes').value].map(Number);
    if(counts.some(n=>!Number.isInteger(n)||n<1||n>50)) return message('Enter 1 to 50 groups and sizes.');
    draft.groups=grid($('axis').value,...counts);page=0;changedRows();
  };
  $('apply').onclick=()=>{
    draft.groups.forEach(g=>g.rows.forEach(r=>r[$('fill-key').value]=$('fill-value').value));changedRows();
  };
  $('shuffle').onclick=()=>{
    const rand=n=>Math.floor(Math.random()*n);
    draft.fields.discount_percentage=[0,0,10,25,80.99,81][rand(6)];
    const rows=draft.simple?[draft.single]:draft.groups.flatMap(g=>g.rows);
    rows.forEach(r=>{
      r.regular=(rand(500000)/100).toFixed(2); r.sale=rand(2)?(rand(600000)/100).toFixed(2):'';
      r.stock=rand(101);r.availability=['instock','outofstock','onbackorder'][rand(3)];r.status=rand(4)?'publish':'draft';
    });
    edited();render();
  };
  $('bulk-action').onchange=()=>{$('bulk-value').value=$('bulk-action').value==='remove_discount'?0:20;syncJson();};
  $('bulk-value').oninput=syncJson;
  $('raw').ontoggle=syncJson;
  $('override').onclick=()=>setRaw(!raw);
  $('copy').onclick=async()=>{
    try {await navigator.clipboard.writeText($('json').value);$('copy').textContent='Copied';setTimeout(()=>$('copy').textContent='Copy JSON',1400);}
    catch { $('json').focus();$('json').select(); }
  };
  function status(text,cls='') {
    $('status').textContent=text; $('status').className=cls;
  }
  function message(text) {
    status('Check inputs','bad');
    $('output').replaceChildren(node('div',text,'lab-error')); reveal();
  }
  function reveal() {
    if(matchMedia('(max-width:990px)').matches) $('response').scrollIntoView({block:'start',behavior:'instant'});
    $('output').scrollTop=0;
  }
  function lock(on) {
    busy=on;
    for(const b of [...modes,$('run'),$('source'),$('reset'),$('suite')]) b.disabled=on;
    lab.querySelector('.lab-editor').inert=on;
  }
  $('source').onchange=async()=>{
    const id=$('source').value;
    setRaw(false);
    if(!id) {syncJson();return;}
    lock(true);
    try {
      let data=lastAdd;
      if(id!=='last') {
        const res=await fetch(lab.dataset.source+'/'+id,{headers:{Accept:'application/json'}});
        if(!res.ok) throw Error('Could not load the selected product. Check your seller session.');
        data=await res.json();
      }
      draft=fromPayload(data);$('scenario').value='custom';render();
    } catch(e) {$('source').value='';message(e.message);}
    finally {lock(false);}
  };
  const output=$('output');
  function folded(title,data) {
    const details=node('details');
    details.append(node('summary',title),node('pre',json(data)));return details;
  }
  function showTable(snapshot) {
    const wrap=node('div',null,'lab-table'), table=node('table'), head=node('tr');
    for(const h of ['Variation','Regular','Sale','Final','Qty']) head.append(node('th',h));
    table.append(head);
    for(const v of snapshot.variations) {
      const tr=node('tr');
      const name=Object.entries(v.attributes||{}).filter(([k])=>!k.startsWith('_')).map(([,v])=>v).join(' / ')||'Simple';
      const label=node('td',name);
      label.append(node('br'),node('small',v.status+' · '+v.stock_status));
      const final=node('td');final.append(node('strong',money(v.price)));
      tr.append(label,node('td',money(v.regular_price)),node('td',money(v.sale_price)),final,node('td',v.stock_quantity));
      table.append(tr);
    }
    wrap.append(table);return wrap;
  }
  function show(result) {
    const {data,code,body,label,elapsed}=result;
    const ok=code===200&&data.rolled_back;
    status(ok?'Accepted':code===422?'Rejected · 422':'Error · '+code,ok?'good':'bad');
    output.replaceChildren(node('h3',label),node('p',elapsed+' ms · '+(ok?'Controller '+data.controller_status+' · Rolled back':'No product saved')));
    if(result.expectation) output.append(node('div',result.expectation,result.matched?'lab-ok':'lab-error'));
    if(ok) {
      const {product:p,variations:vs}=data.after;
      const stats=node('div',null,'lab-stats');
      for(const [title,value] of [['Variations',vs.length],['Stock',p.stock_quantity],['Discount',p.discount_percentage+'%'],['On sale',p.on_sale?'Yes':'No']]) {
        const stat=node('div');stat.append(node('small',title),node('b',value));stats.append(stat);
      }
      output.append(stats);
      const notices=[];
      if(vs.some(v=>Number(v.price)<Number(v.regular_price)) && !p.on_sale)
        notices.push('The product sale flag is off even though a variation has a reduced price.');
      if(vs.some(v=>v.stock_status==='instock' && Number(v.stock_quantity)===0))
        notices.push('A variation is marked in stock with zero units.');
      const keys=vs.map(v=>json(Object.entries(v.attributes||{}).filter(([k])=>!k.startsWith('_')).sort()));
      if(new Set(keys).size!==keys.length) notices.push('Multiple rows have the same customer options.');
      notices.forEach(text=>output.append(node('div',text,'lab-warn')));
      if(data.before) {
        const b=data.before.product;
        output.append(node('p','Before · '+data.before.variations.length+' variations, '+b.stock_quantity+' in stock, '+b.discount_percentage+'% off'));
        const details=node('details');
        details.append(node('summary','Before prices'),showTable(data.before)); output.append(details);
      }
      output.append(node('h3','Resulting prices · EGP'),showTable(data.after));
      if(data.publication_errors.length) {
        const box=node('div',null,'lab-warn');
        box.append(node('strong','Publication checks'));
        data.publication_errors.forEach(s=>box.append(node('div',s)));output.append(box);
      } else output.append(node('p','Publication checks passed.','lab-ok'));
      if(body.operation==='create') output.append(button('Use for an update',()=>{
        if(busy) return;
        remember(body.payload);changeMode('update');$('source').value='last';$('source').dispatchEvent(new Event('change'));
        $('run').scrollIntoView({block:'center'});
      }));
      output.append(folded('Database response',data));
    } else {
      const errors=Object.entries(data.errors||{});
      if(!errors.length) output.append(node('div',data.message||'The server returned an unexpected response.','lab-error'));
      for(const [key,issues] of errors) {
        const block=node('div',null,'lab-error');block.append(node('strong',key));
        for(const issue of [].concat(issues)) block.append(node('div',issue));
        output.append(block);
      }
    }
    output.append(folded('Submitted fields',body.payload));
    reveal();
  }
  function remember(payload) {
    lastAdd=structuredClone(payload);
    $('source').querySelector('[value="last"]').disabled=false;
  }
  function renderHistory() {
    $('history').replaceChildren();
    if(!history.length) $('history').append(node('p','Tests appear here until you leave this page.'));
    history.forEach(r=>{
      const b=button('',()=>{if(!busy) show(r);},'lab-log');
      b.append(node('span',r.label),node('span',r.code===200?'Accepted':String(r.code),r.code===200?'lab-ok':'bad'));
      $('history').append(b);
    });
  }
  $('clear').onclick=()=>{history.length=0;renderHistory();};
  async function submit(body,label) {
    const start=performance.now();
    let code=0,data={};
    try {
      const response=await fetch(lab.dataset.run,{method:'POST',headers:{
        Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content
      },body:JSON.stringify(body)});
      code=response.status;
      data=await response.json();
      if(code>=500) data={message:'The backend raised an error. Inspect the Laravel log for details.'};
      if(code===429) data={message:'Vendor write limit reached. Wait a minute before retrying.'};
    } catch(e) {data={message:'Unable to read the response. Check your session and connection.'};}
    const result={code,data,body,label,elapsed:Math.round(performance.now()-start)};
    history.unshift(result);history.length=Math.min(history.length,50);renderHistory();
    return result;
  }
  $('run-again').onclick=()=>$('run').click();
  $('back-inputs').onclick=()=>lab.querySelector('.lab-bar').scrollIntoView({block:'start'});
  $('run').onclick=async()=>{
    if(busy) return;
    let input;
    try {input=raw?JSON.parse($('json').value):current();}
    catch {message('Invalid JSON. Check the commas, brackets and quotation marks.');return;}
    const body={operation:mode,payload:input},source=$('source').value;
    if(mode!=='create'&&source) {
      if(source==='last') body.baseline=lastAdd;
      else body.source_id=source;
    }
    let label=mode==='bulk'?$('bulk-action').selectedOptions[0].textContent:
      mode==='section'?$('section').selectedOptions[0].textContent:$('scenario').selectedOptions[0].textContent;
    if(raw) label='Edited JSON';
    lock(true);status('Running…');output.replaceChildren(node('p','Waiting for the vendor response…'));reveal();
    try {
      const result=await submit(body,actions[mode].toUpperCase()+' · '+label);
      if(result.data.rolled_back && mode==='create') remember(input);
      show(result);
    } finally {lock(false);}
  };
  $('suite').onclick=async()=>{
    if(busy) return;
    // Check the stored result as well as whether the vendor controller accepted the request.
    const expectedPrices={
      'Color × size':[180,202.5,180,202.5], 'Simple product':[100], 'Color only':[180,180],
      'Zero sale clears sale flag':[100], 'Simple sale price flag':[75], 'Size zero':[90,90],
      'Global vs. size sale':[150,168.75,150,168.75], 'Group vs. size sale':[125,150,200,225],
      'Maximum discount · 80.99%':[38.02,42.77,38.02,42.77]
    };
    const tests=cases.map(([label,accept],i)=>({label,body:{operation:'create',payload:payload(preset(i),'create','')},
      accept,prices:expectedPrices[label]}));
    tests.push(
      {label:'Update · new options',body:{operation:'update',payload:payload(sample(),'update','')},accept:true},
      {label:'Section · variation discount',body:{operation:'section',payload:{_section:'variations',has_variations:false,regular_price:100,stock_quantity:5,discount_percentage:25}},accept:true,prices:[75],discount:25},
      {label:'Update · mixed options',body:{operation:'update',payload:payload(preset(4),'update','')},accept:false},
      {label:'Section · 25% off',body:{operation:'section',payload:{_section:'pricing',discount_percentage:25}},accept:true,prices:[75]},
      {label:'Bulk · zero percent keeps small price',body:{operation:'bulk',baseline:{name:'Small price',status:'draft',regular_price:0.5,stock_quantity:5},payload:{action:'increase_price',value:0}},accept:true,prices:[0.5]},
      {label:'Bulk · zero percent preserves sale',body:{operation:'bulk',baseline:{name:'Manual sale',status:'draft',regular_price:100,sale_price:75,stock_quantity:5},payload:{action:'increase_price',value:0}},accept:true,prices:[75]},
      {label:'Bulk · 90% discount cap',body:{operation:'bulk',payload:{action:'set_discount',value:90}},accept:true,prices:[20]}
    );
    lock(true);output.replaceChildren();reveal();
    let passed=0,done=0;
    try {
      for(const test of tests) {
        status((done+1)+' / '+tests.length);
        const result=await submit(test.body,test.label);
        const prices=result.data.after?.variations.map(v=>Number(v.price));
        const product=result.data.after?.product;
        const variations=result.data.after?.variations || [];
        const consistent=product && product.on_sale===variations.some(v=>Number(v.price)<Number(v.regular_price)) &&
          variations.every(v=>v.stock_status!=='instock' || Number(v.stock_quantity)>0);
        const matches=test.accept ? result.data.rolled_back===true && consistent &&
          (test.discount==null || Number(product.discount_percentage)===test.discount) &&
          (!test.prices || json(prices)===json(test.prices)) : result.code===422;
        result.expectation=test.accept ? 'Expected acceptance'+(test.prices?' at '+test.prices.map(money).join(', ')+' EGP':'') : 'Expected a validation error (422)';
        result.matched=matches;
        done++; if(matches) passed++;
        const b=button('',()=>{if(!busy) show(result);},'lab-log');
        b.append(node('span',test.label),node('span',matches?'Passed':'Review',matches?'lab-ok':'bad'));
        output.append(b);
        if([0,401,403,419,429].includes(result.code)) {output.prepend(node('p',result.data.message));break;}
      }
      status(passed+' / '+tests.length+' passed',passed===tests.length?'good':'bad');
      output.prepend(node('p','Select a run to inspect its response. An expected rejection counts as a pass.'));
    } finally {lock(false);}
  };
  const empty=node('div',null,'lab-empty');
  empty.innerHTML='<svg width="44" height="44" viewBox="0 0 48 48" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"><rect x="4" y="7" width="40" height="34" rx="7"/><path d="M5 17h38M11 12h1m4 0h1m-4 12 5 5-5 5m11 0h10"/></svg>';
  empty.append(node('h3','Ready to test'),node('p','Run a test to see validation errors, final prices, stock and publication checks.'));
  output.append(empty);renderHistory();changeMode('create');render();
})();
