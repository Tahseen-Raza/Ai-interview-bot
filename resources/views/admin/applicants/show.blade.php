@extends('layouts.admin')

@section('content')
<h3 class="mb-2">Applicant: {{ $applicant->name }}</h3>
<div class="d-flex flex-wrap align-items-center gap-3 mb-3">
  <div><strong>Email:</strong> {{ $applicant->email }}</div>
  <div><strong>Phone:</strong> {{ $applicant->phone }}</div>

  <div class="ms-auto d-flex align-items-center gap-2">
    <span class="badge rounded-pill text-bg-primary px-3 py-2">
      Total Score: {{ $totalScore }}
    </span>

    {{-- Status dropdown --}}
    <form action="{{ route('admin.applicants.tag',$applicant) }}" method="POST">
      @csrf
      <select name="email_status" class="form-select form-select-sm" onchange="this.form.submit()">
        @foreach (['pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected'] as $k=>$v)
          <option value="{{ $k }}" @selected($applicant->email_status===$k)>{{ $v }}</option>
        @endforeach
      </select>
    </form>
  </div>
</div>

<div class="table-responsive mb-4">
  <table class="table table-bordered table-hover align-middle">
    <thead>
      <tr>
        <th style="width:60px">#</th>
        <th>Question</th>
        <th style="width:160px">Answer</th>
        <th style="width:100px">Score</th>
      </tr>
    </thead>
    <tbody>
      @foreach($answers as $i => $ans)
        <tr>
          <td>{{ $i+1 }}</td>
          <td>{{ optional($ans->question)->question_text ?? ($qText[$ans->question_id] ?? '') }}</td>
          <td>{{ $ans->answer }}</td>
          <td>{{ $ans->score ?? '—' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>

@php
  // agar aap MsToken relationship use kar rahe hain to is line ko apne hisaab se adjust karein
  $connected = \App\Models\MsToken::where('user_id', auth()->id())->exists();
@endphp

@if(!$connected)
  <div class="alert alert-warning d-flex justify-content-between align-items-center">
    <span>Connect Microsoft 365 Calendar to fetch availability & send invites.</span>
    <a href="{{ route('ms.connect') }}" class="btn btn-danger">Connect</a>
  </div>
@endif

{{-- Availability + Invite UI --}}
<div class="card">
  <div class="card-body">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
      <button id="btnCheck" class="btn btn-primary" @disabled(!$connected)>
        Check Availability
      </button>

      <div id="loading" class="text-muted ms-2 d-none">
        <span class="spinner-border spinner-border-sm me-2"></span>Loading...
      </div>
    </div>

    <div id="slotsWrap" class="row">
      <div class="col-md-8">
        <div id="slotsBox" class="list-group small"></div>
        <div id="noSlots" class="text-muted d-none">No free slots found in the next 7 days.</div>
      </div>
      <div class="col-md-4">
        <div class="border rounded p-3">
          <div class="fw-semibold mb-2">Selected Slot</div>
          <div id="picked" class="mb-3 text-secondary">—</div>
          <button id="btnConfirm" class="btn btn-success w-100" disabled>Confirm Invite</button>
        </div>
      </div>
    </div>
  </div>
</div>

<a href="{{ route('admin.applicants.index') }}" class="btn btn-secondary mt-3">Back</a>

@endsection

@push('scripts')
<script>
(function(){
  const btnCheck   = document.getElementById('btnCheck');
  const btnConfirm = document.getElementById('btnConfirm');
  const loading    = document.getElementById('loading');
  const slotsBox   = document.getElementById('slotsBox');
  const noSlots    = document.getElementById('noSlots');
  const pickedEl   = document.getElementById('picked');

  let selected = null; // {start, end, label}

  function fmtISO(dt){ return new Date(dt).toISOString(); }
  function tz(){ return Intl.DateTimeFormat().resolvedOptions().timeZone; }

  function setLoading(on){
    loading.classList.toggle('d-none', !on);
    btnCheck.disabled = on;
  }

  function renderSlots(slots){
    slotsBox.innerHTML = '';
    noSlots.classList.toggle('d-none', !!slots.length);

    slots.forEach((s, idx)=>{
      const id = 'slot_'+idx;
      const item = document.createElement('label');
      item.className = 'list-group-item list-group-item-action d-flex align-items-center gap-2';
      item.innerHTML = `
        <input class="form-check-input m-0" type="radio" name="slot" value="${idx}" id="${id}">
        <span class="ms-1">${s.label}</span>
      `;
      item.querySelector('input').addEventListener('change', ()=>{
        selected = s;
        pickedEl.textContent = s.label;
        btnConfirm.disabled = false;
      });
      slotsBox.appendChild(item);
    });

    // reset selected
    selected = null;
    pickedEl.textContent = '—';
    btnConfirm.disabled = true;
  }

  async function checkAvailability(){
    setLoading(true);
    try {
      // next 7 days, 30-min interval
      const start = new Date();
      const end   = new Date(Date.now()+ 7*24*3600*1000);

      const res = await fetch("{{ route('ms.availability') }}", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": "{{ csrf_token() }}"
        },
        body: JSON.stringify({
  tz: tz(),
  startIso: fmtISO(start),  
  endIso: fmtISO(end),   
  interval: 30
 
  
})
      });

      if(!res.ok){ throw new Error('Availability request failed'); }
      const data = await res.json();

      // Expecting: { slots: [{start, end, label}, ...] }
      const slots = Array.isArray(data.slots) ? data.slots : [];
      renderSlots(slots);
    } catch(err){
      console.error(err);
      alert("Couldn't fetch availability.");
    } finally {
      setLoading(false);
    }
  }

  async function confirmInvite(){
    if(!selected){ return; }
    btnConfirm.disabled = true;
    btnConfirm.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Sending...';

    try{
      const res = await fetch("{{ route('ms.invite') }}", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": "{{ csrf_token() }}"
        },
        body: JSON.stringify({
          subject: "Interview — On Site Fleet Services",
          bodyHtml: "<p>Thanks for applying. Please join the meeting at the scheduled time.</p>",
          startIso: selected.start,
          endIso: selected.end,
          timeZone: tz(),
          attendees: ["{{ $applicant->email }}"],
          location: "Online"
        })
      });

      if(!res.ok){ throw new Error('Invite failed'); }
      const data = await res.json();
      alert('Invite sent! (Calendar event created)');
    } catch(err){
      console.error(err);
      alert('Failed to send invite.');
    } finally{
      btnConfirm.innerHTML = 'Confirm Invite';
      btnConfirm.disabled = !selected;
    }
  }

  btnCheck?.addEventListener('click', checkAvailability);
  btnConfirm?.addEventListener('click', confirmInvite);
})();
</script>
@endpush
