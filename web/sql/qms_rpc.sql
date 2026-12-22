-- OWWA Region 1 PACD & Migrant's Brew QMS - Supabase RPC layer for the React app
-- Run this once in the Supabase Dashboard -> SQL Editor.
-- Every function here replaces one action of the old api/queue.php.
-- Tables still have RLS enabled with no table policies, so the browser can only
-- reach data through these functions.

create extension if not exists pgcrypto;

-- ============================================================
-- Admin sessions (replaces PHP sessions)
-- ============================================================
create table if not exists admin_sessions (
    id bigserial primary key,
    token uuid not null default gen_random_uuid() unique,
    admin_id int not null references admin_users(id) on delete cascade,
    created_at timestamp not null default (now() at time zone 'Asia/Manila'),
    expires_at timestamp not null default ((now() at time zone 'Asia/Manila') + interval '12 hours')
);
alter table admin_sessions enable row level security;

-- ============================================================
-- Helpers
-- ============================================================
create or replace function qms_now() returns timestamp
language sql stable as $$ select (now() at time zone 'Asia/Manila') $$;

create or replace function qms_today() returns date
language sql stable as $$ select (now() at time zone 'Asia/Manila')::date $$;

create or replace function qms_lane_of(p_counter_id int) returns text
language sql immutable as $$ select case when p_counter_id = 3 then 'CASH' else 'PA' end $$;

create or replace function qms_json_slice(p jsonb, n int) returns jsonb
language sql immutable as $$
  select coalesce(jsonb_agg(value order by ord), '[]'::jsonb)
  from jsonb_array_elements(coalesce(p, '[]'::jsonb)) with ordinality as t(value, ord)
  where ord <= n
$$;

create or replace function qms_admin_id(p_token uuid) returns int
language sql stable security definer set search_path = public, extensions, pg_temp as $$
  select admin_id from admin_sessions
  where token = p_token and expires_at > qms_now()
  limit 1
$$;

create or replace function qms_verify_admin_password(p_admin_id int, p_password text) returns boolean
language sql stable security definer set search_path = public, extensions, pg_temp as $$
  select coalesce((
    select replace(password_hash, '$2y$', '$2a$')
         = crypt(p_password, replace(password_hash, '$2y$', '$2a$'))
    from admin_users where id = p_admin_id
  ), false)
$$;

-- ============================================================
-- Daily 8:00 AM reset (runs on first request after the reset time)
-- ============================================================
create or replace function qms_execute_daily_reset(p_manual boolean default false)
returns void
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_today date := qms_today();
  v_now timestamp := qms_now();
begin
  update queues set status = 'cancelled', completed_at = v_now
  where status in ('waiting', 'serving') and queue_date < v_today;

  update counters set current_queue_id = null, duty_officer = null, updated_at = v_now;

  insert into settings (setting_key, setting_value, updated_at)
  values ('last_auto_reset_date', to_char(v_today, 'YYYY-MM-DD'), v_now),
         ('last_auto_reset_time', to_char(v_now, 'YYYY-MM-DD HH24:MI:SS'), v_now)
  on conflict (setting_key) do update
    set setting_value = excluded.setting_value, updated_at = excluded.updated_at;

  insert into system_events (counter_id, ticket_num, first_name, event_type, created_at)
  values (0, 0, 'DAILY_8AM_RESET', 'reset', v_now);
end $$;

create or replace function qms_check_auto_reset()
returns void
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_today text := to_char(qms_today(), 'YYYY-MM-DD');
  v_last text;
  v_enabled text;
  v_time text;
begin
  select setting_value into v_last from settings where setting_key = 'last_auto_reset_date';
  if v_last = v_today then
    return;
  end if;
  select setting_value into v_enabled from settings where setting_key = 'auto_reset_enabled';
  if coalesce(v_enabled, '1') <> '1' then
    return;
  end if;
  select setting_value into v_time from settings where setting_key = 'auto_reset_time';
  if to_char(qms_now(), 'HH24:MI') >= coalesce(v_time, '08:00') then
    perform qms_execute_daily_reset(false);
  end if;
end $$;

-- ============================================================
-- Lane order: 2 Priority : 1 Regular pattern
-- ============================================================
create or replace function qms_lane_order(p_lane text)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_lane text := case when upper(coalesce(p_lane, '')) = 'CASH' then 'CASH' else 'PA' end;
  v_streak int := 0;
  v_prio jsonb := '[]'::jsonb;
  v_reg jsonb := '[]'::jsonb;
  v_out jsonb := '[]'::jsonb;
  v_row record;
  v_p int := 0;
  v_r int := 0;
  v_pc int;
  v_rc int;
begin
  for v_row in
    select is_priority from system_events
    where event_type = 'called' and service_type = v_lane
      and created_at >= qms_today()::timestamp
    order by id desc limit 2
  loop
    if coalesce(v_row.is_priority, 0) = 1 then
      v_streak := v_streak + 1;
    else
      exit;
    end if;
  end loop;

  for v_row in
    select id, ticket_num, queue_date, first_name, full_name, contact_num,
           gender, ofw_category, service_type, is_priority, priority_type,
           priority_note, companion_count, created_at
    from queues
    where status = 'waiting' and service_type = v_lane
    order by id asc
  loop
    if coalesce(v_row.is_priority, 0) = 1 then
      v_prio := v_prio || jsonb_build_array(to_jsonb(v_row));
    else
      v_reg := v_reg || jsonb_build_array(to_jsonb(v_row));
    end if;
  end loop;

  v_pc := jsonb_array_length(v_prio);
  v_rc := jsonb_array_length(v_reg);

  while v_p < v_pc or v_r < v_rc loop
    if v_p < v_pc and (v_streak < 2 or v_r >= v_rc) then
      v_out := v_out || jsonb_build_array(v_prio -> v_p);
      v_p := v_p + 1;
      v_streak := v_streak + 1;
    elsif v_r < v_rc then
      v_out := v_out || jsonb_build_array(v_reg -> v_r);
      v_r := v_r + 1;
      v_streak := 0;
    end if;
  end loop;

  return v_out;
end $$;

-- ============================================================
-- Period range helper for reports
-- ============================================================
create or replace function qms_period_range(p_type text, p_date text, p_year text, p_num text, p_date_to text default null)
returns table(r_from date, r_to date, r_label text, r_subtitle text)
language plpgsql stable set search_path = public, pg_temp as $$
declare
  v_today date := qms_today();
  v_type text := lower(coalesce(nullif(btrim(coalesce(p_type, '')), ''), 'monthly'));
  v_year int := coalesce(nullif(btrim(coalesce(p_year, '')), '')::int, extract(year from v_today)::int);
  v_num int := nullif(btrim(coalesce(p_num, '')), '')::int;
  v_from date;
  v_to date;
  v_q int;
  v_s int;
  v_name text;
  v_txt text;
begin
  if v_type = 'daily' then
    v_from := coalesce(nullif(btrim(coalesce(p_date, '')), '')::date, v_today);
    v_to := v_from;
    return query select v_from, v_to,
      upper(to_char(v_from, 'FMMonth FMDD, YYYY')),
      to_char(v_from, 'FMDay, FMMonth FMDD, YYYY');
  elsif v_type = 'weekly' then
    v_from := coalesce(nullif(btrim(coalesce(p_date, '')), '')::date, v_today);
    v_from := v_from - (extract(isodow from v_from)::int - 1);
    v_to := v_from + 6;
    return query select v_from, v_to,
      'WEEK ' || to_char(v_from, 'IW') || ' (' || upper(to_char(v_from, 'FMMon FMDD')) || ' - ' || upper(to_char(v_to, 'FMMon FMDD, YYYY')) || ')',
      to_char(v_from, 'FMMonth FMDD') || ' to ' || to_char(v_to, 'FMMonth FMDD, YYYY');
  elsif v_type = 'monthly' then
    v_txt := coalesce(nullif(btrim(coalesce(p_date, '')), ''), to_char(v_today, 'YYYY-MM'));
    v_from := (v_txt || '-01')::date;
    v_to := (v_from + interval '1 month - 1 day')::date;
    return query select v_from, v_to,
      upper(to_char(v_from, 'FMMonth, YYYY')),
      to_char(v_from, 'FMMonth') || ' 1 - ' || to_char(v_to, 'FMMonth FMDD, YYYY');
  elsif v_type = 'quarterly' then
    v_q := coalesce(v_num, ceil(extract(month from v_today)::numeric / 3)::int);
    if v_q = 1 then
      v_from := make_date(v_year, 1, 1); v_to := make_date(v_year, 3, 31); v_name := '1ST QUARTER (JAN - MAR)';
    elsif v_q = 2 then
      v_from := make_date(v_year, 4, 1); v_to := make_date(v_year, 6, 30); v_name := '2ND QUARTER (APR - JUN)';
    elsif v_q = 3 then
      v_from := make_date(v_year, 7, 1); v_to := make_date(v_year, 9, 30); v_name := '3RD QUARTER (JUL - SEP)';
    else
      v_from := make_date(v_year, 10, 1); v_to := make_date(v_year, 12, 31); v_name := '4TH QUARTER (OCT - DEC)';
    end if;
    return query select v_from, v_to, v_name || ', ' || v_year,
      to_char(v_from, 'FMMon') || ' 1 to ' || to_char(v_to, 'FMMon FMDD, YYYY');
  elsif v_type = 'semi_annual' then
    v_s := coalesce(v_num, case when extract(month from v_today) <= 6 then 1 else 2 end);
    if v_s = 1 then
      v_from := make_date(v_year, 1, 1); v_to := make_date(v_year, 6, 30); v_name := '1ST SEMESTER (JAN - JUN)';
    else
      v_from := make_date(v_year, 7, 1); v_to := make_date(v_year, 12, 31); v_name := '2ND SEMESTER (JUL - DEC)';
    end if;
    return query select v_from, v_to, v_name || ', ' || v_year,
      to_char(v_from, 'FMMon') || ' 1 to ' || to_char(v_to, 'FMMon FMDD, YYYY');
  elsif v_type = 'annual' then
    return query select make_date(v_year, 1, 1), make_date(v_year, 12, 31),
      'CALENDAR YEAR ' || v_year,
      'January 1 to December 31, ' || v_year;
  else
    v_from := coalesce(nullif(btrim(coalesce(p_date, '')), '')::date, v_today);
    v_to := coalesce(nullif(btrim(coalesce(p_date_to, '')), '')::date, v_today);
    return query select v_from, v_to,
      upper(to_char(v_from, 'FMMon FMDD, YYYY')) || ' - ' || upper(to_char(v_to, 'FMMon FMDD, YYYY')),
      to_char(v_from, 'YYYY-MM-DD') || ' to ' || to_char(v_to, 'YYYY-MM-DD');
  end if;
end $$;

-- ============================================================
-- 0. Portal: live counts and counter duty officers
-- ============================================================
create or replace function qms_get_portal_state()
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_waiting int;
  v_served int;
  v_officers jsonb;
begin
  perform qms_check_auto_reset();
  select count(*) into v_waiting from queues where status = 'waiting';
  select count(*) into v_served from queues where queue_date = qms_today() and status = 'completed';
  select coalesce(jsonb_object_agg(id::text, coalesce(duty_officer, '')), '{}'::jsonb) into v_officers from counters;
  return jsonb_build_object('success', true, 'waiting_count', v_waiting, 'served_count', v_served, 'officers', v_officers);
end $$;

-- ============================================================
-- 1. GUARD: issue ticket
-- ============================================================
create or replace function qms_issue_ticket(payload jsonb)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_full text;
  v_first text;
  v_raw_contact text;
  v_contact text := '';
  v_digits text;
  v_companion int;
  v_gender text;
  v_ofw text;
  v_service text;
  v_priority int;
  v_ptype text;
  v_pnote text;
  v_raw_ptype text;
  v_today date := qms_today();
  v_now timestamp := qms_now();
  v_custom int;
  v_ticket int;
  v_id int;
  v_wait int;
begin
  perform qms_check_auto_reset();

  v_full := upper(btrim(coalesce(payload->>'full_name', payload->>'first_name', '')));
  v_first := upper(btrim(coalesce(payload->>'first_name', '')));
  if v_first = '' and v_full <> '' then
    v_first := split_part(v_full, ' ', 1);
  end if;
  if v_full = '' and v_first <> '' then
    v_full := v_first;
  end if;
  if v_full = '' then
    return jsonb_build_object('success', false, 'message', 'Please enter client name.');
  end if;

  v_raw_contact := btrim(coalesce(payload->>'contact_num', ''));
  if v_raw_contact <> '' then
    v_digits := regexp_replace(v_raw_contact, '[^0-9]', '', 'g');
    if left(v_digits, 3) = '639' and length(v_digits) = 12 then
      v_digits := '0' || substr(v_digits, 3);
    elsif length(v_digits) = 10 and left(v_digits, 1) = '9' then
      v_digits := '0' || v_digits;
    end if;
    if length(v_digits) = 11 and left(v_digits, 2) in ('09', '08') then
      v_contact := substr(v_digits, 1, 4) || '-' || substr(v_digits, 5, 3) || '-' || substr(v_digits, 8, 4);
    else
      v_contact := v_raw_contact;
    end if;
  end if;

  v_companion := greatest(0, coalesce(nullif(payload->>'companion_count', '')::int, 0));
  v_gender := case when payload->>'gender' in ('Male', 'Female') then payload->>'gender' else 'Male' end;
  v_ofw := case when payload->>'ofw_category' in ('Land-Based', 'Sea-Based') then payload->>'ofw_category' else 'Land-Based' end;
  v_service := upper(btrim(coalesce(payload->>'service_type', 'PA')));
  if v_service not in ('PA', 'CASH') then
    v_service := 'PA';
  end if;

  v_priority := case when coalesce(nullif(payload->>'is_priority', '')::int, 0) = 1 then 1 else 0 end;
  v_raw_ptype := upper(btrim(coalesce(payload->>'priority_type', '')));
  if v_priority = 1 then
    if v_raw_ptype not in ('PWD', 'SENIOR', 'PREGNANT', 'OTHER') then
      return jsonb_build_object('success', false, 'message', 'Please select a valid priority category.');
    end if;
    v_ptype := v_raw_ptype;
    v_pnote := case when v_ptype = 'OTHER' and btrim(coalesce(payload->>'priority_note', '')) <> ''
                    then left(btrim(payload->>'priority_note'), 100) else null end;
  else
    v_ptype := null;
    v_pnote := null;
  end if;

  v_custom := coalesce(nullif(payload->>'ticket_num', '')::int, 0);

  perform pg_advisory_xact_lock(hashtext('qms_issue_ticket_' || to_char(v_today, 'YYYY-MM-DD')));

  if v_custom > 0 then
    v_ticket := v_custom;
  else
    select coalesce(max(ticket_num), 0) + 1 into v_ticket from queues where queue_date = v_today;
  end if;

  insert into queues (ticket_num, queue_date, first_name, full_name, contact_num, gender, ofw_category,
                      service_type, is_priority, priority_type, priority_note, companion_count, status, created_at)
  values (v_ticket, v_today, v_first, v_full, v_contact, v_gender, v_ofw,
          v_service, v_priority, v_ptype, v_pnote, v_companion, 'waiting', v_now)
  returning id into v_id;

  select count(*) into v_wait from queues where status = 'waiting' and service_type = v_service;

  return jsonb_build_object('success', true, 'data', jsonb_build_object(
    'id', v_id,
    'ticket_num', v_ticket,
    'first_name', v_first,
    'full_name', v_full,
    'contact_num', v_contact,
    'gender', v_gender,
    'ofw_category', v_ofw,
    'service_type', v_service,
    'is_priority', v_priority,
    'priority_type', v_ptype,
    'priority_note', v_pnote,
    'companion_count', v_companion,
    'queue_date', to_char(v_today, 'YYYY-MM-DD'),
    'created_at', to_char(v_now, 'HH12:MI AM'),
    'waiting_count', v_wait
  ));
end $$;

-- ============================================================
-- 1b. GUARD: update a waiting ticket lane / priority
-- ============================================================
create or replace function qms_update_waiting_ticket(payload jsonb)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_id int := coalesce(nullif(payload->>'queue_id', '')::int, 0);
  v_service text;
  v_priority int;
  v_ptype text;
  v_pnote text;
  v_raw_ptype text;
  v_status text;
  v_count int;
begin
  if v_id <= 0 then
    return jsonb_build_object('success', false, 'message', 'Invalid ticket ID.');
  end if;

  v_service := upper(btrim(coalesce(payload->>'service_type', 'PA')));
  if v_service not in ('PA', 'CASH') then
    v_service := 'PA';
  end if;
  v_priority := case when coalesce(nullif(payload->>'is_priority', '')::int, 0) = 1 then 1 else 0 end;
  v_raw_ptype := upper(btrim(coalesce(payload->>'priority_type', '')));

  if v_priority = 1 then
    if v_raw_ptype not in ('PWD', 'SENIOR', 'PREGNANT', 'OTHER') then
      return jsonb_build_object('success', false, 'message', 'Please select a valid priority category.');
    end if;
    v_ptype := v_raw_ptype;
    v_pnote := case when v_ptype = 'OTHER' and btrim(coalesce(payload->>'priority_note', '')) <> ''
                    then left(btrim(payload->>'priority_note'), 100) else null end;
  else
    v_ptype := null;
    v_pnote := null;
  end if;

  update queues
  set service_type = v_service, is_priority = v_priority, priority_type = v_ptype, priority_note = v_pnote
  where id = v_id and status = 'waiting';
  get diagnostics v_count = row_count;

  if v_count = 0 then
    select status into v_status from queues where id = v_id;
    if v_status is null then
      return jsonb_build_object('success', false, 'message', 'Ticket not found.');
    elsif v_status <> 'waiting' then
      return jsonb_build_object('success', false, 'message', 'Only waiting tickets can be updated.');
    else
      return jsonb_build_object('success', true, 'message', 'No changes made.');
    end if;
  end if;

  return jsonb_build_object('success', true, 'message', 'Ticket queue assignment updated.');
end $$;

-- ============================================================
-- 2. TV DISPLAY: now serving state
-- ============================================================
create or replace function qms_get_display_state()
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_c1 jsonb;
  v_c2 jsonb;
  v_c3 jsonb;
  v_latest jsonb;
  v_served int;
  v_pa jsonb;
  v_cash jsonb;
  v_recent jsonb;
  v_now timestamp := qms_now();
begin
  perform qms_check_auto_reset();

  select jsonb_build_object('c_id', c.id, 'counter_name', c.name) || to_jsonb(q)
  into v_c1
  from counters c
  join queues q on q.id = c.current_queue_id and q.status = 'serving'
  where c.id = 1 limit 1;

  select jsonb_build_object('c_id', c.id, 'counter_name', c.name) || to_jsonb(q)
  into v_c2
  from counters c
  join queues q on q.id = c.current_queue_id and q.status = 'serving'
  where c.id = 2 limit 1;

  select jsonb_build_object('c_id', c.id, 'counter_name', c.name) || to_jsonb(q)
  into v_c3
  from counters c
  join queues q on q.id = c.current_queue_id and q.status = 'serving'
  where c.id = 3 limit 1;

  select to_jsonb(e) into v_latest from (
    select id, counter_id, ticket_num, first_name, event_type, service_type, is_priority, priority_type, created_at
    from system_events
    where created_at >= v_now - interval '15 seconds'
    order by id desc limit 1
  ) e;

  select count(*) into v_served from queues where queue_date = qms_today() and status = 'completed';

  v_pa := qms_json_slice(qms_lane_order('PA'), 6);
  v_cash := qms_json_slice(qms_lane_order('CASH'), 6);

  select coalesce(jsonb_agg(to_jsonb(t) order by t.id desc), '[]'::jsonb) into v_recent from (
    select id, ticket_num, first_name, full_name, service_type, is_priority, priority_type, priority_note, created_at
    from queues where status = 'waiting' order by id desc limit 5
  ) t;

  return jsonb_build_object(
    'success', true,
    'counter1', v_c1,
    'counter2', v_c2,
    'counter3', v_c3,
    'upcoming', qms_json_slice(qms_lane_order('PA') || qms_lane_order('CASH'), 6),
    'upcoming_pa', v_pa,
    'upcoming_cash', v_cash,
    'recent_waiting', v_recent,
    'latest_event', v_latest,
    'total_served', v_served,
    'total_queued_today', (select count(*) from queues where queue_date = qms_today()),
    'server_time', to_char(v_now, 'HH12:MI:SS AM'),
    'server_date', to_char(v_now, 'FMDay, FMMonth FMDD, YYYY')
  );
end $$;

-- ============================================================
-- 3. STAFF: call next
-- ============================================================
create or replace function qms_call_next(p_counter_id int)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_lane text;
  v_next jsonb;
  v_id int;
  v_ticket int;
  v_first text;
  v_prio int;
  v_ptype text;
  v_pnote text;
  v_now timestamp := qms_now();
begin
  if p_counter_id is null or p_counter_id not in (1, 2, 3) then
    return jsonb_build_object('success', false, 'message', 'Invalid counter ID.');
  end if;

  perform qms_check_auto_reset();
  v_lane := qms_lane_of(p_counter_id);

  perform pg_advisory_xact_lock(hashtext('qms_lane_' || v_lane));

  update queues set status = 'completed', completed_at = v_now
  where counter_id = p_counter_id and status = 'serving';

  v_next := qms_lane_order(v_lane) -> 0;

  if v_next is null or v_next = 'null'::jsonb then
    update counters set current_queue_id = null, updated_at = v_now where id = p_counter_id;
    return jsonb_build_object('success', false, 'message',
      case when v_lane = 'CASH' then 'No Cash Counter clients currently waiting in queue.'
           else 'No PA Counter clients currently waiting in queue.' end);
  end if;

  v_id := (v_next->>'id')::int;
  v_ticket := (v_next->>'ticket_num')::int;
  v_first := v_next->>'first_name';
  v_prio := coalesce((v_next->>'is_priority')::int, 0);
  v_ptype := v_next->>'priority_type';
  v_pnote := v_next->>'priority_note';

  update queues
  set status = 'serving', counter_id = p_counter_id, called_at = v_now, called_count = called_count + 1
  where id = v_id;

  update counters set current_queue_id = v_id, updated_at = v_now where id = p_counter_id;

  insert into system_events (counter_id, ticket_num, first_name, event_type, service_type, is_priority, priority_type, created_at)
  values (p_counter_id, v_ticket, v_first, 'called', v_lane, v_prio, v_ptype, v_now);

  return jsonb_build_object('success', true, 'data', jsonb_build_object(
    'id', v_id, 'ticket_num', v_ticket, 'first_name', v_first, 'counter_id', p_counter_id,
    'service_type', v_lane, 'is_priority', v_prio, 'priority_type', v_ptype, 'priority_note', v_pnote));
end $$;

-- ============================================================
-- 4. STAFF: recall
-- ============================================================
create or replace function qms_recall(p_counter_id int)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_row queues%rowtype;
  v_now timestamp := qms_now();
begin
  if p_counter_id is null or p_counter_id not in (1, 2, 3) then
    return jsonb_build_object('success', false, 'message', 'Invalid counter ID.');
  end if;

  select * into v_row from queues where counter_id = p_counter_id and status = 'serving' limit 1;
  if not found then
    return jsonb_build_object('success', false, 'message',
      'No active client currently being served at ' ||
      case when p_counter_id = 3 then 'Cash Counter' else 'Counter ' || p_counter_id end);
  end if;

  update queues set called_count = called_count + 1 where id = v_row.id;

  insert into system_events (counter_id, ticket_num, first_name, event_type, service_type, is_priority, priority_type, created_at)
  values (p_counter_id, v_row.ticket_num, v_row.first_name, 'recalled',
          coalesce(v_row.service_type, qms_lane_of(p_counter_id)),
          coalesce(v_row.is_priority, 0), v_row.priority_type, v_now);

  return jsonb_build_object('success', true, 'message', 'Recalled ' || v_row.first_name,
    'data', jsonb_build_object('id', v_row.id, 'ticket_num', v_row.ticket_num, 'first_name', v_row.first_name,
      'service_type', v_row.service_type, 'is_priority', v_row.is_priority, 'priority_type', v_row.priority_type));
end $$;

-- ============================================================
-- 5. STAFF: complete / cancel (simple)
-- ============================================================
create or replace function qms_complete(p_counter_id int)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_now timestamp := qms_now();
begin
  update queues set status = 'completed', completed_at = v_now
  where counter_id = p_counter_id and status = 'serving';
  update counters set current_queue_id = null, updated_at = v_now where id = p_counter_id;
  return jsonb_build_object('success', true, 'message', 'Transaction marked as completed.');
end $$;

create or replace function qms_cancel(p_counter_id int)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_now timestamp := qms_now();
begin
  update queues set status = 'cancelled', completed_at = v_now
  where counter_id = p_counter_id and status = 'serving';
  update counters set current_queue_id = null, updated_at = v_now where id = p_counter_id;
  return jsonb_build_object('success', true, 'message', 'Marked as No-Show / Cancelled.');
end $$;

-- ============================================================
-- 5b. STAFF: service catalog
-- ============================================================
create or replace function qms_get_service_catalog()
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_all jsonb;
  v_grouped jsonb;
begin
  select coalesce(jsonb_agg(to_jsonb(t) order by t.sort_order, t.id), '[]'::jsonb) into v_all
  from (select id, category, service_name, sort_order
        from pacd_service_catalog where is_active = 1 order by sort_order, id) t;

  select coalesce(jsonb_object_agg(g.category, g.items), '{}'::jsonb) into v_grouped
  from (
    select t.category, jsonb_agg(to_jsonb(t) order by t.sort_order, t.id) as items
    from (select id, category, service_name, sort_order
          from pacd_service_catalog where is_active = 1) t
    group by t.category
  ) g;

  return jsonb_build_object('success', true, 'catalog', v_all, 'grouped', v_grouped);
end $$;

-- ============================================================
-- 5c. STAFF: complete with services
-- ============================================================
create or replace function qms_complete_with_services(payload jsonb)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_counter int := coalesce(nullif(payload->>'counter_id', '')::int, 0);
  v_qid int := coalesce(nullif(payload->>'queue_id', '')::int, 0);
  v_officer text := coalesce(nullif(btrim(coalesce(payload->>'duty_officer', '')), ''), 'Duty Officer');
  v_remarks text := btrim(coalesce(payload->>'remarks', ''));
  v_gender text;
  v_ofw text;
  v_gender_in text := btrim(coalesce(payload->>'gender', ''));
  v_ofw_in text := btrim(coalesce(payload->>'ofw_category', ''));
  v_services jsonb := coalesce(payload->'services', '[]'::jsonb);
  v_row queues%rowtype;
  v_s jsonb;
  v_count int := 0;
  v_today date := qms_today();
  v_now timestamp := qms_now();
begin
  perform qms_check_auto_reset();

  v_gender := case when v_gender_in in ('Male', 'Female') then v_gender_in else null end;
  v_ofw := case when v_ofw_in in ('Land-Based', 'Sea-Based') then v_ofw_in else null end;
  if jsonb_typeof(v_services) <> 'array' then
    v_services := '[]'::jsonb;
  end if;

  if v_qid <= 0 then
    select id into v_qid from queues where counter_id = v_counter and status = 'serving' limit 1;
  end if;
  if coalesce(v_qid, 0) = 0 then
    return jsonb_build_object('success', false, 'message', 'No active client to complete.');
  end if;

  update queues
  set status = 'completed', completed_at = v_now,
      gender = coalesce(v_gender, gender),
      ofw_category = coalesce(v_ofw, ofw_category)
  where id = v_qid;

  update counters set current_queue_id = null, updated_at = v_now where id = v_counter;

  select * into v_row from queues where id = v_qid;

  v_gender := coalesce(v_gender, case when v_row.gender in ('Male', 'Female') then v_row.gender else 'Male' end);
  v_ofw := coalesce(v_ofw, case when v_row.ofw_category in ('Land-Based', 'Sea-Based') then v_row.ofw_category else 'Land-Based' end);

  for v_s in select value from jsonb_array_elements(v_services) loop
    if btrim(coalesce(v_s->>'service_name', '')) <> '' then
      insert into pacd_client_services (queue_id, service_id, service_category, service_name, action_type,
                                         gender, ofw_category, companion_count, counter_id, duty_officer, remarks, service_date)
      values (
        v_qid,
        coalesce(nullif(v_s->>'service_id', '')::int, null),
        coalesce(nullif(btrim(coalesce(v_s->>'service_category', '')), ''), 'OTHERS'),
        btrim(v_s->>'service_name'),
        case when v_s->>'action_type' in ('Inquired', 'Offered', 'Availed') then v_s->>'action_type' else 'Inquired' end,
        v_gender,
        v_ofw,
        coalesce(v_row.companion_count, 0),
        v_counter,
        v_officer,
        v_remarks,
        v_today
      );
      v_count := v_count + 1;
    end if;
  end loop;

  return jsonb_build_object('success', true,
    'message', 'Transaction completed and ' || v_count || ' service(s) recorded successfully.');
end $$;

-- ============================================================
-- 5d. PSD monitoring report matrix
-- ============================================================
create or replace function qms_get_psd_report(payload jsonb)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_type text := lower(coalesce(nullif(payload->>'period_type', ''), 'monthly'));
  v_from date;
  v_to date;
  v_label text;
  v_sub text;
  v_categories jsonb;
  v_grand jsonb;
  v_unique int;
  v_officers jsonb;
  v_cats text[] := array[
    'EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM',
    'SOCIAL PROTECTION AND WELFARE SERVICES',
    'REPATRIATION RELATED SERVICES',
    'MEMBERSHIP PROMOTION',
    'OTHERS'];
begin
  select r_from, r_to, r_label, r_subtitle into v_from, v_to, v_label, v_sub
  from qms_period_range(v_type, coalesce(payload->>'date_value', ''), coalesce(payload->>'year_value', ''),
                        coalesce(payload->>'period_num', ''), coalesce(payload->>'date_to', ''));

  with agg as (
    select trim(service_category) as service_category,
           trim(service_name) as service_name,
           sum(case when gender = 'Male' and ofw_category = 'Land-Based' then 1 else 0 end)::int as male_land,
           sum(case when gender = 'Male' and ofw_category = 'Sea-Based' then 1 else 0 end)::int as male_sea,
           sum(case when gender = 'Female' and ofw_category = 'Land-Based' then 1 else 0 end)::int as female_land,
           sum(case when gender = 'Female' and ofw_category = 'Sea-Based' then 1 else 0 end)::int as female_sea,
           count(*)::int as total_services
    from pacd_client_services
    where service_date between v_from and v_to
    group by 1, 2
  ),
  catalog as (
    select id, category, service_name, sort_order
    from pacd_service_catalog where is_active = 1
  ),
  extras as (
    select a.* from agg a
    where not exists (
      select 1 from catalog c where c.category = a.service_category and c.service_name = a.service_name
    )
  ),
  items as (
    select c.category, c.id, c.service_name, c.sort_order, 0 as src,
           coalesce(a.male_land, 0) as ml, coalesce(a.male_sea, 0) as ms,
           coalesce(a.female_land, 0) as fl, coalesce(a.female_sea, 0) as fs
    from catalog c
    left join agg a on a.service_category = c.category and a.service_name = c.service_name
    union all
    select case when e.service_category = any(v_cats) then e.service_category else 'OTHERS' end,
           null, e.service_name, 9999, 1,
           e.male_land, e.male_sea, e.female_land, e.female_sea
    from extras e
  ),
  item_rows as (
    select category, id, service_name, sort_order, src, ml, ms, ml + ms as mt,
           fl, fs, fl + fs as ft, ml + ms + fl + fs as tt
    from items
  ),
  cat_agg as (
    select i.category,
           jsonb_agg(jsonb_build_object(
             'id', i.id, 'service_name', i.service_name,
             'male_land', i.ml, 'male_sea', i.ms, 'male_total', i.mt,
             'female_land', i.fl, 'female_sea', i.fs, 'female_total', i.ft,
             'total_services', i.tt
           ) order by i.src, i.sort_order, i.id nulls last, i.service_name) as items,
           sum(i.ml) as ml, sum(i.ms) as ms, sum(i.mt) as mt,
           sum(i.fl) as fl, sum(i.fs) as fs, sum(i.ft) as ft, sum(i.tt) as tt
    from item_rows i group by i.category
  ),
  all_cats as (
    select category from (select unnest(v_cats) as category union select distinct category from item_rows) u
  ),
  final as (
    select c.category,
           coalesce(a.items, '[]'::jsonb) as items,
           coalesce(a.ml, 0) as ml, coalesce(a.ms, 0) as ms, coalesce(a.mt, 0) as mt,
           coalesce(a.fl, 0) as fl, coalesce(a.fs, 0) as fs, coalesce(a.ft, 0) as ft, coalesce(a.tt, 0) as tt,
           array_position(v_cats, c.category) as pos
    from all_cats c
    left join cat_agg a on a.category = c.category
  )
  select jsonb_agg(jsonb_build_object(
           'category', f.category,
           'items', f.items,
           'subtotal', jsonb_build_object(
             'male_land', f.ml, 'male_sea', f.ms, 'male_total', f.mt,
             'female_land', f.fl, 'female_sea', f.fs, 'female_total', f.ft,
             'total_services', f.tt))
           order by f.pos nulls last, f.category),
         jsonb_build_object(
           'male_land', coalesce(sum(f.ml), 0), 'male_sea', coalesce(sum(f.ms), 0), 'male_total', coalesce(sum(f.mt), 0),
           'female_land', coalesce(sum(f.fl), 0), 'female_sea', coalesce(sum(f.fs), 0), 'female_total', coalesce(sum(f.ft), 0),
           'total_services', coalesce(sum(f.tt), 0))
  into v_categories, v_grand
  from final f;

  select count(distinct queue_id) into v_unique
  from pacd_client_services where service_date between v_from and v_to;

  -- Clean and dedupe officer names for the period: trim, collapse spaces,
  -- uppercase so "Rome" and "ROME" count as one name. Keep the "Duty Officer"
  -- placeholder only when no named officer is recorded.
  with names as (
    select upper(regexp_replace(btrim(duty_officer), '\s+', ' ', 'g')) as name,
           min(service_date) as first_day
    from pacd_client_services
    where service_date between v_from and v_to
      and duty_officer is not null and btrim(duty_officer) <> ''
    group by 1
  )
  select coalesce(jsonb_agg(f.name order by f.first_day, f.name), '[]'::jsonb) into v_officers
  from names f
  where f.name <> 'DUTY OFFICER'
     or not exists (select 1 from names n2 where n2.name <> 'DUTY OFFICER');

  return jsonb_build_object(
    'success', true,
    'period', jsonb_build_object('from', to_char(v_from, 'YYYY-MM-DD'), 'to', to_char(v_to, 'YYYY-MM-DD'),
                                 'label', v_label, 'subtitle', v_sub),
    'period_type', v_type,
    'categories', coalesce(v_categories, '[]'::jsonb),
    'grand_total', v_grand,
    'unique_clients', v_unique,
    'duty_officers', v_officers
  );
end $$;

-- ============================================================
-- 5f. settings
-- ============================================================
create or replace function qms_get_settings()
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_settings jsonb;
begin
  select coalesce(jsonb_object_agg(setting_key, setting_value), '{}'::jsonb) into v_settings from settings;
  return jsonb_build_object('success', true, 'settings', v_settings);
end $$;

create or replace function qms_save_setting(p_key text, p_value text)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
begin
  if p_key is null or p_key not in ('gsheet_id') then
    return jsonb_build_object('success', false, 'message', 'Setting not allowed.');
  end if;
  insert into settings (setting_key, setting_value, updated_at)
  values (p_key, coalesce(p_value, ''), qms_now())
  on conflict (setting_key) do update
    set setting_value = excluded.setting_value, updated_at = excluded.updated_at;
  return jsonb_build_object('success', true, 'message', 'Google Sheet ID saved successfully.');
end $$;

-- ============================================================
-- 5h/5i. duty officers
-- ============================================================
create or replace function qms_set_duty_officer(p_counter_id int, p_name text)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_name text := btrim(coalesce(p_name, ''));
begin
  if p_counter_id is null or p_counter_id <= 0 or v_name = '' then
    return jsonb_build_object('success', false, 'message', 'Duty Officer name cannot be blank.');
  end if;
  update counters set duty_officer = v_name, updated_at = qms_now() where id = p_counter_id;
  insert into duty_officers (name) values (v_name) on conflict (name) do nothing;
  return jsonb_build_object('success', true, 'duty_officer', v_name);
end $$;

create or replace function qms_get_duty_officers()
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_officers jsonb;
  v_counters jsonb;
begin
  select coalesce(jsonb_agg(jsonb_build_object('id', id, 'name', name, 'designation', designation) order by name), '[]'::jsonb)
  into v_officers from duty_officers where is_active = 1;

  select coalesce(jsonb_agg(jsonb_build_object('id', id, 'name', name, 'duty_officer', duty_officer) order by id), '[]'::jsonb)
  into v_counters from counters;

  return jsonb_build_object('success', true, 'officers', v_officers, 'counters', v_counters);
end $$;

-- ============================================================
-- 7. STAFF: counter state
-- ============================================================
create or replace function qms_get_staff_state(p_counter_id int)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_lane text := qms_lane_of(p_counter_id);
  v_officer text;
  v_cur jsonb;
  v_ordered jsonb;
  v_served int;
  v_avg numeric;
begin
  perform qms_check_auto_reset();

  select duty_officer into v_officer from counters where id = p_counter_id;

  select to_jsonb(q) into v_cur from queues q
  where q.counter_id = p_counter_id and q.status = 'serving' limit 1;

  v_ordered := qms_lane_order(v_lane);

  select count(*) into v_served from queues
  where queue_date = qms_today() and counter_id = p_counter_id and status = 'completed';

  select round(avg(extract(epoch from (completed_at - called_at))) / 60.0, 1) into v_avg
  from queues
  where queue_date = qms_today() and counter_id = p_counter_id and status = 'completed'
    and called_at is not null and completed_at is not null;

  return jsonb_build_object(
    'success', true,
    'counter_id', p_counter_id,
    'lane', v_lane,
    'duty_officer', coalesce(v_officer, ''),
    'current', coalesce(v_cur, 'null'::jsonb),
    'total_waiting', jsonb_array_length(v_ordered),
    'next_list', qms_json_slice(v_ordered, 8),
    'served_today', v_served,
    'avg_service_mins', coalesce(v_avg, 0)
  );
end $$;

-- ============================================================
-- 8. audit reports
-- ============================================================
create or replace function qms_get_audit_reports(payload jsonb)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_from date := coalesce(nullif(payload->>'date_from', '')::date, qms_today());
  v_to date := coalesce(nullif(payload->>'date_to', '')::date, qms_today());
  v_counter int := coalesce(nullif(payload->>'counter_id', '')::int, 0);
  v_status text := coalesce(nullif(payload->>'status', ''), '');
  v_stats jsonb;
  v_logs jsonb;
begin
  perform qms_check_auto_reset();

  select jsonb_build_object(
    'total_queued', count(*),
    'total_completed', coalesce(sum(case when status = 'completed' then 1 else 0 end), 0),
    'counter1_completed', coalesce(sum(case when status = 'completed' and counter_id = 1 then 1 else 0 end), 0),
    'counter2_completed', coalesce(sum(case when status = 'completed' and counter_id = 2 then 1 else 0 end), 0),
    'counter3_completed', coalesce(sum(case when status = 'completed' and counter_id = 3 then 1 else 0 end), 0),
    'total_cancelled', coalesce(sum(case when status = 'cancelled' then 1 else 0 end), 0),
    'total_waiting', coalesce(sum(case when status = 'waiting' then 1 else 0 end), 0),
    'avg_wait_mins', coalesce(round(avg(case when called_at is not null
        then extract(epoch from (called_at - created_at)) end) / 60.0, 1), 0),
    'avg_serve_mins', coalesce(round(avg(case when status = 'completed' and called_at is not null and completed_at is not null
        then extract(epoch from (completed_at - called_at)) end) / 60.0, 1), 0)
  ) into v_stats
  from queues where queue_date between v_from and v_to;

  select coalesce(jsonb_agg(to_jsonb(t) order by t.id desc), '[]'::jsonb) into v_logs from (
    select q.id, q.ticket_num, q.queue_date, q.first_name,
      case when q.counter_id is null then '—'
           when q.counter_id = 3 then 'Cash Counter'
           else 'Counter ' || q.counter_id end as counter_id,
      coalesce(q.service_type, 'PA') as service_type,
      coalesce(q.is_priority, 0) as is_priority,
      q.priority_type, q.priority_note,
      coalesce(q.companion_count, 0) as companion_count,
      q.status, q.called_count,
      to_char(q.created_at, 'HH12:MI AM') as created_time,
      case when q.called_at is null then '—' else to_char(q.called_at, 'HH12:MI AM') end as called_time,
      case when q.completed_at is null then '—' else to_char(q.completed_at, 'HH12:MI AM') end as completed_time,
      case when q.called_at is not null and q.created_at is not null and q.called_at >= q.created_at then
        floor(extract(epoch from (q.called_at - q.created_at)) / 60)::int || 'm ' ||
        (extract(epoch from (q.called_at - q.created_at))::int % 60) || 's'
      else '—' end as wait_duration,
      case when q.completed_at is not null and q.called_at is not null and q.completed_at >= q.called_at then
        floor(extract(epoch from (q.completed_at - q.called_at)) / 60)::int || 'm ' ||
        (extract(epoch from (q.completed_at - q.called_at))::int % 60) || 's'
      else '—' end as serve_duration
    from queues q
    where q.queue_date between v_from and v_to
      and (v_counter = 0 or q.counter_id = v_counter)
      and (v_status = '' or q.status = v_status)
  ) t;

  return jsonb_build_object('success', true, 'stats', v_stats, 'logs', v_logs);
end $$;

-- ============================================================
-- ADMIN: auth
-- ============================================================
create or replace function qms_admin_status()
returns jsonb
language sql security definer set search_path = public, pg_temp as $$
  select jsonb_build_object('success', true, 'has_admin', (select count(*) from admin_users) > 0)
$$;

create or replace function qms_admin_register(payload jsonb)
returns jsonb
language plpgsql security definer set search_path = public, extensions, pg_temp as $$
declare
  v_token uuid := nullif(payload->>'token', '')::uuid;
  v_username text := btrim(coalesce(payload->>'username', ''));
  v_full text := btrim(coalesce(payload->>'full_name', ''));
  v_password text := coalesce(payload->>'password', '');
  v_count int;
  v_id int;
  v_new_token uuid;
begin
  select count(*) into v_count from admin_users;
  if v_count > 0 and qms_admin_id(v_token) is null then
    return jsonb_build_object('success', false, 'message', 'An administrator account already exists. Please log in.');
  end if;
  if length(v_username) < 3 then
    return jsonb_build_object('success', false, 'message', 'Username must be at least 3 characters.');
  end if;
  if v_full = '' then
    return jsonb_build_object('success', false, 'message', 'Full name is required.');
  end if;
  if length(v_password) < 6 then
    return jsonb_build_object('success', false, 'message', 'Password must be at least 6 characters.');
  end if;
  if exists (select 1 from admin_users where username = v_username) then
    return jsonb_build_object('success', false, 'message', 'Username is already taken.');
  end if;

  insert into admin_users (username, password_hash, full_name, created_at, last_login)
  values (v_username, crypt(v_password, gen_salt('bf', 10)), v_full, qms_now(), qms_now())
  returning id into v_id;

  insert into admin_sessions (admin_id) values (v_id) returning token into v_new_token;

  return jsonb_build_object('success', true,
    'message', 'Administrator account successfully registered and signed in!',
    'admin_name', v_full, 'admin_user', v_username, 'token', v_new_token);
end $$;

create or replace function qms_admin_login(payload jsonb)
returns jsonb
language plpgsql security definer set search_path = public, extensions, pg_temp as $$
declare
  v_username text := btrim(coalesce(payload->>'username', ''));
  v_password text := coalesce(payload->>'password', '');
  v_user admin_users%rowtype;
  v_new_token uuid;
begin
  if v_username = '' or v_password = '' then
    return jsonb_build_object('success', false, 'message', 'Username and password are required.');
  end if;

  select * into v_user from admin_users where username = v_username limit 1;

  if found and replace(v_user.password_hash, '$2y$', '$2a$')
      = crypt(v_password, replace(v_user.password_hash, '$2y$', '$2a$')) then
    update admin_users set last_login = qms_now() where id = v_user.id;
    delete from admin_sessions where expires_at < qms_now();
    insert into admin_sessions (admin_id) values (v_user.id) returning token into v_new_token;
    return jsonb_build_object('success', true,
      'message', 'Login successful. Welcome back, ' || v_user.full_name || '!',
      'admin_name', v_user.full_name, 'admin_user', v_user.username, 'token', v_new_token);
  end if;

  perform pg_sleep(0.3);
  return jsonb_build_object('success', false, 'message', 'Invalid username or password.');
end $$;

create or replace function qms_admin_logout(p_token uuid)
returns jsonb
language sql security definer set search_path = public, pg_temp as $$
  delete from admin_sessions where token = p_token;
  select jsonb_build_object('success', true, 'message', 'Logged out successfully.');
$$;

create or replace function qms_admin_update_credentials(
  p_token uuid,
  p_current_password text,
  p_full_name text,
  p_username text,
  p_new_password text
)
returns jsonb
language plpgsql security definer set search_path = public, extensions, pg_temp as $$
declare
  v_admin int := qms_admin_id(p_token);
  v_full text := btrim(coalesce(p_full_name, ''));
  v_username text := btrim(coalesce(p_username, ''));
  v_new_password text := coalesce(p_new_password, '');
  v_old admin_users%rowtype;
  v_changed text := '';
begin
  if v_admin is null then
    return jsonb_build_object('success', false, 'unauthorized', true, 'message', 'Unauthorized. Please log in as administrator.');
  end if;

  select * into v_old from admin_users where id = v_admin;
  if not found then
    return jsonb_build_object('success', false, 'unauthorized', true, 'message', 'Administrator account not found.');
  end if;

  if v_full = '' then
    return jsonb_build_object('success', false, 'message', 'Full name is required.');
  end if;
  if length(v_username) < 3 then
    return jsonb_build_object('success', false, 'message', 'Username must be at least 3 characters.');
  end if;
  if exists (select 1 from admin_users where lower(username) = lower(v_username) and id <> v_admin) then
    return jsonb_build_object('success', false, 'message', 'Username is already taken.');
  end if;
  if v_new_password <> '' and length(v_new_password) < 6 then
    return jsonb_build_object('success', false, 'message', 'New password must be at least 6 characters.');
  end if;

  if not qms_verify_admin_password(v_admin, coalesce(p_current_password, '')) then
    perform pg_sleep(0.3);
    return jsonb_build_object('success', false, 'message', 'Current password is incorrect.');
  end if;

  if v_full <> v_old.full_name then v_changed := v_changed || 'name '; end if;
  if v_username <> v_old.username then v_changed := v_changed || 'username '; end if;
  if v_new_password <> '' then v_changed := v_changed || 'password '; end if;
  if v_changed = '' then
    return jsonb_build_object('success', false, 'message', 'No changes to save.');
  end if;

  if v_new_password <> '' then
    update admin_users
    set full_name = v_full, username = v_username,
        password_hash = crypt(v_new_password, gen_salt('bf', 10))
    where id = v_admin;
  else
    update admin_users
    set full_name = v_full, username = v_username
    where id = v_admin;
  end if;

  -- Keep this session; sign out other sessions after a credential change.
  delete from admin_sessions where admin_id = v_admin and token <> p_token;

  return jsonb_build_object('success', true,
    'message', 'Administrator ' || btrim(v_changed) || ' updated successfully.',
    'admin_name', v_full, 'admin_user', v_username);
end $$;

-- ============================================================
-- ADMIN: system stats and maintenance
-- ============================================================
create or replace function qms_admin_get_system_stats(p_token uuid)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_admin int := qms_admin_id(p_token);
  v_today date := qms_today();
  v_stats jsonb;
begin
  if v_admin is null then
    return jsonb_build_object('success', false, 'unauthorized', true, 'message', 'Unauthorized. Please log in as administrator.');
  end if;

  select jsonb_build_object(
    'tickets_today', (select count(*) from queues where queue_date = v_today),
    'waiting_today', (select count(*) from queues where queue_date = v_today and status = 'waiting'),
    'served_today', (select count(*) from queues where queue_date = v_today and status = 'completed'),
    'services_today', (select count(*) from pacd_client_services where service_date = v_today),
    'all_time_tickets', (select count(*) from queues),
    'all_time_services', (select count(*) from pacd_client_services),
    'counters', (select coalesce(jsonb_agg(jsonb_build_object(
        'id', id, 'name', name, 'duty_officer', duty_officer, 'current_queue_id', current_queue_id) order by id), '[]'::jsonb) from counters),
    'admins', (select coalesce(jsonb_agg(jsonb_build_object(
        'id', id, 'username', username, 'full_name', full_name,
        'created_at', created_at, 'last_login', last_login) order by id), '[]'::jsonb) from admin_users),
    'auto_reset', jsonb_build_object(
        'enabled', (select coalesce((select setting_value from settings where setting_key = 'auto_reset_enabled'), '1') = '1'),
        'time', (select coalesce((select setting_value from settings where setting_key = 'auto_reset_time'), '08:00')),
        'last_date', (select coalesce((select setting_value from settings where setting_key = 'last_auto_reset_date'), '')),
        'last_time', (select coalesce((select setting_value from settings where setting_key = 'last_auto_reset_time'), ''))),
    'current_admin', jsonb_build_object(
        'username', (select username from admin_users where id = v_admin),
        'full_name', (select full_name from admin_users where id = v_admin))
  ) into v_stats;

  return jsonb_build_object('success', true, 'stats', v_stats);
end $$;

create or replace function qms_admin_reset_today(p_token uuid)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_admin int := qms_admin_id(p_token);
  v_today date := qms_today();
  v_now timestamp := qms_now();
begin
  if v_admin is null then
    return jsonb_build_object('success', false, 'unauthorized', true, 'message', 'Unauthorized. Please log in as administrator.');
  end if;
  delete from pacd_client_services where service_date = v_today;
  delete from queues where queue_date = v_today;
  update counters set current_queue_id = null, updated_at = v_now;
  insert into system_events (counter_id, ticket_num, first_name, event_type, created_at)
  values (0, 0, 'SYSTEM_RESET', 'reset', v_now);
  return jsonb_build_object('success', true,
    'message', 'Today''s active queue and service logs have been reset. Queuing will start at Ticket #1 today.');
end $$;

create or replace function qms_admin_clear_test_data(p_token uuid)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_admin int := qms_admin_id(p_token);
begin
  if v_admin is null then
    return jsonb_build_object('success', false, 'unauthorized', true, 'message', 'Unauthorized. Please log in as administrator.');
  end if;
  delete from pacd_client_services where duty_officer in ('Officer Ana', 'Officer Ben');
  delete from queues where id in (10, 11, 12, 13) or full_name in ('ROBERTO DELA CRUZ', 'KATHERINE BERNARDO');
  return jsonb_build_object('success', true,
    'message', 'Sample test data (Officer Ana, Officer Ben, and test queues) have been completely removed!');
end $$;

create or replace function qms_admin_wipe_all_data(p_token uuid, p_password text)
returns jsonb
language plpgsql security definer set search_path = public, extensions, pg_temp as $$
declare
  v_admin int := qms_admin_id(p_token);
  v_now timestamp := qms_now();
begin
  if v_admin is null then
    return jsonb_build_object('success', false, 'unauthorized', true, 'message', 'Unauthorized. Please log in as administrator.');
  end if;
  if coalesce(p_password, '') = '' then
    return jsonb_build_object('success', false, 'message', 'Admin password confirmation is required for Factory Reset.');
  end if;
  if not qms_verify_admin_password(v_admin, p_password) then
    return jsonb_build_object('success', false, 'message', 'Incorrect password! Factory reset aborted.');
  end if;

  delete from pacd_client_services;
  perform setval(pg_get_serial_sequence('pacd_client_services', 'id'), 1, false);
  delete from queues;
  perform setval(pg_get_serial_sequence('queues', 'id'), 1, false);
  update counters set current_queue_id = null, duty_officer = null, updated_at = v_now;
  delete from system_events;
  insert into system_events (counter_id, ticket_num, first_name, event_type, created_at)
  values (0, 0, 'FACTORY_WIPE', 'reset', v_now);

  return jsonb_build_object('success', true,
    'message', 'FACTORY RESET COMPLETE: All queue tickets and client assistance transactions have been wiped. Ticket numbering will start cleanly at Ticket #1.');
end $$;

create or replace function qms_admin_reset_duty_officers(p_token uuid)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_admin int := qms_admin_id(p_token);
begin
  if v_admin is null then
    return jsonb_build_object('success', false, 'unauthorized', true, 'message', 'Unauthorized. Please log in as administrator.');
  end if;
  update counters set duty_officer = null;
  return jsonb_build_object('success', true,
    'message', 'Duty officers on Counter 1, Counter 2, and Cash Counter have been cleared. Staff will be prompted to check in their name when entering station.');
end $$;

create or replace function qms_admin_set_duty_officer(p_token uuid, p_counter_id int, p_name text)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_admin int := qms_admin_id(p_token);
  v_name text := btrim(coalesce(p_name, ''));
begin
  if v_admin is null then
    return jsonb_build_object('success', false, 'unauthorized', true, 'message', 'Unauthorized. Please log in as administrator.');
  end if;
  if p_counter_id is null or p_counter_id <= 0 then
    return jsonb_build_object('success', false, 'message', 'Invalid counter ID.');
  end if;
  update counters set duty_officer = nullif(v_name, ''), updated_at = qms_now() where id = p_counter_id;
  if v_name <> '' then
    insert into duty_officers (name) values (v_name) on conflict (name) do nothing;
  end if;
  return jsonb_build_object('success', true, 'message', 'Station duty officer updated successfully.');
end $$;

create or replace function qms_admin_trigger_8am_reset(p_token uuid)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_admin int := qms_admin_id(p_token);
begin
  if v_admin is null then
    return jsonb_build_object('success', false, 'unauthorized', true, 'message', 'Unauthorized. Please log in as administrator.');
  end if;
  perform qms_execute_daily_reset(true);
  return jsonb_build_object('success', true,
    'message', 'Daily 8:00 AM Reset executed successfully! All queues, active counter stations, and duty officers have been reset.');
end $$;

create or replace function qms_admin_save_auto_reset_settings(p_token uuid, p_enabled text, p_time text)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_admin int := qms_admin_id(p_token);
  v_enabled text := case when p_enabled = '1' then '1' else '0' end;
  v_time text := coalesce(nullif(btrim(p_time), ''), '08:00');
  v_now timestamp := qms_now();
begin
  if v_admin is null then
    return jsonb_build_object('success', false, 'unauthorized', true, 'message', 'Unauthorized. Please log in as administrator.');
  end if;
  insert into settings (setting_key, setting_value, updated_at) values
    ('auto_reset_enabled', v_enabled, v_now), ('auto_reset_time', v_time, v_now)
  on conflict (setting_key) do update
    set setting_value = excluded.setting_value, updated_at = excluded.updated_at;
  return jsonb_build_object('success', true, 'message', 'Auto-reset configuration updated successfully.');
end $$;

-- ============================================================
-- ADMIN: duty officer roster import (Excel / CSV)
-- ============================================================
create or replace function qms_admin_import_duty_officers(p_token uuid, p_officers jsonb)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_admin int := qms_admin_id(p_token);
  v_item jsonb;
  v_name text;
  v_desig text;
  v_added int := 0;
  v_updated int := 0;
  v_skipped int := 0;
  v_seen text[] := array[]::text[];
begin
  if v_admin is null then
    return jsonb_build_object('success', false, 'unauthorized', true, 'message', 'Unauthorized. Please log in as administrator.');
  end if;
  if p_officers is null or jsonb_typeof(p_officers) <> 'array' then
    return jsonb_build_object('success', false, 'message', 'No duty officer names were sent.');
  end if;

  for v_item in select value from jsonb_array_elements(p_officers) loop
    v_name := upper(btrim(coalesce(
      case when jsonb_typeof(v_item) = 'object' then v_item->>'name' else v_item #>> '{}' end, '')));
    v_name := left(v_name, 150);
    if v_name = '' then
      v_skipped := v_skipped + 1;
      continue;
    end if;
    if v_name = any(v_seen) then
      v_skipped := v_skipped + 1;
      continue;
    end if;
    v_seen := array_append(v_seen, v_name);
    v_desig := nullif(left(upper(btrim(coalesce(
      case when jsonb_typeof(v_item) = 'object' then v_item->>'designation' else '' end, ''))), 150), '');

    if exists (select 1 from duty_officers where name = v_name) then
      update duty_officers
      set designation = coalesce(v_desig, designation), is_active = 1
      where name = v_name;
      v_updated := v_updated + 1;
    else
      insert into duty_officers (name, designation, is_active) values (v_name, v_desig, 1);
      v_added := v_added + 1;
    end if;
  end loop;

  return jsonb_build_object('success', true,
    'added', v_added, 'updated', v_updated, 'skipped', v_skipped,
    'message', 'Duty officer roster updated: ' || v_added || ' added, ' || v_updated || ' already in roster'
      || case when v_skipped > 0 then ', ' || v_skipped || ' skipped.' else '.' end);
end $$;

-- ============================================================
-- ADMIN: backup and restore
-- ============================================================
create table if not exists qms_backups (
    id bigserial primary key,
    created_at timestamp not null default (now() at time zone 'Asia/Manila'),
    reason text not null default 'auto_5pm',
    row_counts jsonb not null default '{}'::jsonb,
    payload jsonb not null
);
alter table qms_backups enable row level security;

create or replace function qms_build_backup(p_by text default 'system')
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_tables text[] := array['queues', 'pacd_client_services', 'pacd_service_catalog', 'settings',
                           'counters', 'system_events', 'duty_officers'];
  v_out jsonb := '{}'::jsonb;
  v_counts jsonb := '{}'::jsonb;
  v_tbl text;
  v_rows jsonb;
begin
  foreach v_tbl in array v_tables loop
    execute format('select coalesce(jsonb_agg(to_jsonb(t)), ''[]''::jsonb) from %I t', v_tbl) into v_rows;
    v_out := v_out || jsonb_build_object(v_tbl, v_rows);
    v_counts := v_counts || jsonb_build_object(v_tbl, jsonb_array_length(v_rows));
  end loop;

  return jsonb_build_object(
    'format', 'owwa_qms_backup',
    'version', 1,
    'database', 'supabase',
    'generated_at', to_char(qms_now(), 'YYYY-MM-DD HH24:MI:SS'),
    'generated_by', coalesce(nullif(btrim(coalesce(p_by, '')), ''), 'system'),
    'row_counts', v_counts,
    'tables', v_out
  );
end $$;

create or replace function qms_create_scheduled_backup(p_reason text default 'auto_5pm')
returns bigint
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_payload jsonb;
  v_id bigint;
begin
  v_payload := qms_build_backup('system');
  insert into qms_backups (created_at, reason, row_counts, payload)
  values (qms_now(), coalesce(nullif(btrim(coalesce(p_reason, '')), ''), 'auto_5pm'),
          coalesce(v_payload->'row_counts', '{}'::jsonb), v_payload)
  returning id into v_id;

  delete from qms_backups
  where id not in (select id from qms_backups order by id desc limit 30);

  return v_id;
end $$;

-- Runs from pg_cron every hour at minute 0. It only saves one backup during
-- the 5:00 PM hour (Asia/Manila), so it works even if cron.timezone is GMT.
create or replace function qms_auto_backup_due()
returns boolean
language plpgsql security definer set search_path = public, pg_temp as $$
begin
  if extract(hour from qms_now()) <> 17 then
    return false;
  end if;
  if exists (select 1 from qms_backups where reason = 'auto_5pm' and created_at::date = qms_today()) then
    return false;
  end if;
  perform qms_create_scheduled_backup('auto_5pm');
  return true;
end $$;

create or replace function qms_admin_list_backups(p_token uuid)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_admin int := qms_admin_id(p_token);
  v_list jsonb;
begin
  if v_admin is null then
    return jsonb_build_object('success', false, 'unauthorized', true, 'message', 'Unauthorized. Please log in as administrator.');
  end if;

  select coalesce(jsonb_agg(jsonb_build_object(
      'id', id,
      'created_at', created_at,
      'stamp', to_char(created_at, 'YYYYMMDD_HH24MISS'),
      'reason', reason,
      'row_counts', row_counts) order by id desc), '[]'::jsonb)
  into v_list
  from (select * from qms_backups order by id desc limit 30) b;

  return jsonb_build_object('success', true, 'backups', v_list);
end $$;

create or replace function qms_admin_get_backup(p_token uuid, p_id bigint)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_admin int := qms_admin_id(p_token);
  v_payload jsonb;
begin
  if v_admin is null then
    return jsonb_build_object('success', false, 'unauthorized', true, 'message', 'Unauthorized. Please log in as administrator.');
  end if;

  select payload into v_payload from qms_backups where id = p_id;
  if v_payload is null then
    return jsonb_build_object('success', false, 'message', 'Backup not found. It may have been removed by the 30-backup limit.');
  end if;

  return jsonb_build_object('success', true, 'backup', v_payload);
end $$;

create or replace function qms_admin_backup(p_token uuid)
returns jsonb
language plpgsql security definer set search_path = public, pg_temp as $$
declare
  v_admin int := qms_admin_id(p_token);
  v_user text;
begin
  if v_admin is null then
    return jsonb_build_object('success', false, 'unauthorized', true, 'message', 'Unauthorized. Please log in as administrator.');
  end if;

  select username into v_user from admin_users where id = v_admin;
  return jsonb_build_object('success', true, 'backup', qms_build_backup(coalesce(v_user, 'admin')));
end $$;

create or replace function qms_admin_restore_backup(p_token uuid, p_password text, p_data jsonb)
returns jsonb
language plpgsql security definer set search_path = public, extensions, pg_temp as $$
declare
  v_admin int := qms_admin_id(p_token);
  v_tables text[] := array['queues', 'pacd_client_services', 'pacd_service_catalog', 'settings',
                           'counters', 'system_events', 'duty_officers'];
  v_tbl text;
  v_rows jsonb;
  v_total int := 0;
  v_count int;
  v_parts text := '';
  v_seq text;
  v_max bigint;
begin
  if v_admin is null then
    return jsonb_build_object('success', false, 'unauthorized', true, 'message', 'Unauthorized. Please log in as administrator.');
  end if;
  if coalesce(p_password, '') = '' then
    return jsonb_build_object('success', false, 'message', 'Admin password confirmation is required to restore a backup.');
  end if;
  if not qms_verify_admin_password(v_admin, p_password) then
    return jsonb_build_object('success', false, 'message', 'Incorrect password! Restore aborted.');
  end if;
  if p_data is null or p_data->>'format' is distinct from 'owwa_qms_backup' then
    return jsonb_build_object('success', false, 'message', 'This file is not an OWWA QMS backup file.');
  end if;
  if p_data->'tables' is null or jsonb_typeof(p_data->'tables') <> 'object' then
    return jsonb_build_object('success', false, 'message', 'This backup file contains no data tables.');
  end if;

  for v_tbl in select jsonb_object_keys(p_data->'tables') loop
    if not (v_tbl = any(v_tables)) then
      return jsonb_build_object('success', false, 'message', 'Backup contains an unexpected table ("' || v_tbl || '"). Restore aborted.');
    end if;
    if jsonb_typeof(p_data->'tables'->v_tbl) <> 'array' then
      return jsonb_build_object('success', false, 'message', 'Backup table "' || v_tbl || '" is malformed. Restore aborted.');
    end if;
  end loop;

  begin
    foreach v_tbl in array v_tables loop
      continue when p_data->'tables'->v_tbl is null;
      v_rows := p_data->'tables'->v_tbl;

      execute format('delete from %I', v_tbl);
      if jsonb_array_length(v_rows) > 0 then
        execute format('insert into %I select * from jsonb_populate_recordset(null::%I, $1)', v_tbl, v_tbl) using v_rows;
      end if;

      v_count := jsonb_array_length(v_rows);
      v_total := v_total + v_count;
      v_parts := v_parts || v_tbl || ' (' || v_count || ') ';
    end loop;
  exception when others then
    return jsonb_build_object('success', false, 'message', 'Restore failed and was rolled back: ' || sqlerrm);
  end;

  foreach v_tbl in array v_tables loop
    v_seq := pg_get_serial_sequence(v_tbl, 'id');
    if v_seq is not null then
      execute format('select coalesce(max(id), 0) from %I', v_tbl) into v_max;
      if v_max > 0 then
        perform setval(v_seq, v_max, true);
      else
        perform setval(v_seq, 1, false);
      end if;
    end if;
  end loop;

  return jsonb_build_object('success', true,
    'message', 'Backup restored successfully — ' || v_total || ' rows reloaded: ' || rtrim(v_parts) || '. Administrator logins were left untouched.');
end $$;

-- ============================================================
-- Grants: only the browser RPCs are callable with the publishable key
-- ============================================================
do $$
declare
  f text;
  fns text[] := array[
    'qms_get_portal_state()',
    'qms_issue_ticket(jsonb)',
    'qms_update_waiting_ticket(jsonb)',
    'qms_get_display_state()',
    'qms_call_next(int)',
    'qms_recall(int)',
    'qms_complete(int)',
    'qms_cancel(int)',
    'qms_get_service_catalog()',
    'qms_complete_with_services(jsonb)',
    'qms_get_psd_report(jsonb)',
    'qms_get_settings()',
    'qms_save_setting(text,text)',
    'qms_set_duty_officer(int,text)',
    'qms_get_duty_officers()',
    'qms_get_staff_state(int)',
    'qms_get_audit_reports(jsonb)',
    'qms_admin_status()',
    'qms_admin_register(jsonb)',
    'qms_admin_login(jsonb)',
    'qms_admin_logout(uuid)',
    'qms_admin_update_credentials(uuid,text,text,text,text)',
    'qms_admin_get_system_stats(uuid)',
    'qms_admin_reset_today(uuid)',
    'qms_admin_clear_test_data(uuid)',
    'qms_admin_wipe_all_data(uuid,text)',
    'qms_admin_reset_duty_officers(uuid)',
    'qms_admin_set_duty_officer(uuid,int,text)',
    'qms_admin_trigger_8am_reset(uuid)',
    'qms_admin_save_auto_reset_settings(uuid,text,text)',
    'qms_admin_backup(uuid)',
    'qms_admin_restore_backup(uuid,text,jsonb)',
    'qms_admin_list_backups(uuid)',
    'qms_admin_get_backup(uuid,bigint)',
    'qms_admin_import_duty_officers(uuid,jsonb)'
  ];
begin
  foreach f in array fns loop
    execute format('grant execute on function public.%s to anon, authenticated', f);
  end loop;
end $$;
revoke all on function public.qms_build_backup(text) from public, anon, authenticated;
revoke all on function public.qms_create_scheduled_backup(text) from public, anon, authenticated;
revoke all on function public.qms_auto_backup_due() from public, anon, authenticated;

-- ============================================================
-- Automatic 5:00 PM backup schedule (pg_cron)
-- pg_cron runs in GMT; the job runs every hour at :00 and the
-- function saves one backup only during the 5:00 PM Manila hour.
-- ============================================================
create extension if not exists pg_cron with schema pg_catalog;
do $$
begin
  begin
    perform cron.unschedule('qms-auto-backup-5pm');
  exception when others then null;
  end;
  perform cron.schedule('qms-auto-backup-5pm', '0 * * * *', 'select public.qms_auto_backup_due()');
end $$;
