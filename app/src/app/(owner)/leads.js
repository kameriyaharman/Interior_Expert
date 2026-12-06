import { useState } from 'react';
import { ScrollView, Text, View } from 'react-native';
import * as Linking from 'expo-linking';
import { router } from 'expo-router';
import { Btn, Card, Chip, Field, Loading, Muted, Pill, Screen, notify } from '../../components/ui';
import { api } from '../../lib/api';
import { useLoad } from '../../lib/useLoad';
import { C, inrShort } from '../../lib/theme';

const STATUSES = [['', 'All'], ['new', 'New'], ['follow_up', 'Follow-up'], ['visit_fixed', 'Visit fixed'], ['quote_sent', 'Quote sent'], ['won', 'Won'], ['lost', 'Lost']];
const SOURCES = ['call', 'instagram', 'google', 'referral', 'walkin', 'whatsapp'];

export default function Leads() {
  const [st, setSt] = useState('');
  const { data, loading, reload } = useLoad(`leads${st ? '?status=' + st : ''}`);
  const [adding, setAdding] = useState(false);
  const [f, setF] = useState({ name: '', phone: '', property: '', home_type: '', source: 'call', notes: '' });
  const [open, setOpen] = useState(null);
  const add = async () => {
    try { await api.post('leads', f); setAdding(false); setF({ name: '', phone: '', property: '', home_type: '', source: 'call', notes: '' }); reload(); } catch (e) { notify('Error', e.message); }
  };
  const setStatus = async (id, status) => { try { await api.post(`leads/${id}`, { status }); reload(); } catch (e) { notify('Error', e.message); } };
  const c = data?.counts || {};
  return (
    <Screen title="Leads" sub={data ? `${data.week} this week` : ' '} refreshing={loading} onRefresh={reload}
      right={<Btn small title={adding ? 'Close' : '+ Lead'} onPress={() => setAdding(!adding)} />}>
      <View style={{ flexDirection: 'row', gap: 8, marginBottom: 8 }}>
        <Card style={{ flex: 1, alignItems: 'center' }}><Text style={{ fontWeight: '800', fontSize: 18 }}>{c.new || 0}</Text><Muted>New</Muted></Card>
        <Card style={{ flex: 1, alignItems: 'center' }}><Text style={{ fontWeight: '800', fontSize: 18 }}>{c.visit_fixed || 0}</Text><Muted>Visit fixed</Muted></Card>
        <Card style={{ flex: 1, alignItems: 'center' }}><Text style={{ fontWeight: '800', fontSize: 18 }}>{c.quote_sent || 0}</Text><Muted>Quote sent</Muted></Card>
        <Card style={{ flex: 1, alignItems: 'center' }}><Text style={{ fontWeight: '800', fontSize: 18 }}>{c.won || 0}</Text><Muted>Won</Muted></Card>
      </View>
      {adding ? (
        <Card>
          <Field label="Name" value={f.name} onChangeText={(v) => setF({ ...f, name: v })} />
          <Field label="Mobile" value={f.phone} keyboardType="phone-pad" onChangeText={(v) => setF({ ...f, phone: v })} />
          <Field label="Property" value={f.property} onChangeText={(v) => setF({ ...f, property: v })} />
          <Field label="Home type" value={f.home_type} onChangeText={(v) => setF({ ...f, home_type: v })} placeholder="2BHK" />
          <ScrollView horizontal style={{ marginBottom: 8 }}>{SOURCES.map((s) => <Chip key={s} label={s} on={f.source === s} onPress={() => setF({ ...f, source: s })} />)}</ScrollView>
          <Field label="Notes" value={f.notes} onChangeText={(v) => setF({ ...f, notes: v })} />
          <Btn title="Save lead" onPress={add} disabled={!f.name} />
        </Card>
      ) : null}
      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginBottom: 8 }}>
        {STATUSES.map(([k, l]) => <Chip key={k} label={l} on={st === k} onPress={() => setSt(k)} />)}
      </ScrollView>
      {!data && loading ? <Loading /> : null}
      {(data?.leads || []).map((l) => (
        <Card key={l.id} onPress={() => setOpen(open === l.id ? null : l.id)}>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
            <Text style={{ fontWeight: '800', color: C.ink, flex: 1 }}>{l.name}</Text>
            <Pill status={l.status} />
          </View>
          <Muted>{[l.home_type, l.property, l.budget_max ? `${inrShort(l.budget_min || 0)}–${inrShort(l.budget_max)}` : null].filter(Boolean).join(' · ')}</Muted>
          <Muted>Source: {l.source}{l.notes ? ' · ' + l.notes : ''}</Muted>
          {open === l.id ? (
            <View style={{ marginTop: 10 }}>
              <View style={{ flexDirection: 'row', gap: 8, flexWrap: 'wrap', marginBottom: 8 }}>
                {l.phone ? <Btn small kind="light" title="📞 Call" onPress={() => Linking.openURL('tel:' + l.phone)} /> : null}
                {l.phone ? <Btn small kind="light" title="💬 WhatsApp" onPress={() => Linking.openURL('https://wa.me/91' + l.phone)} /> : null}
                <Btn small title="🧾 Quote" onPress={() => router.push({ pathname: '/new-quote', params: { lead_id: l.id, name: l.name } })} />
              </View>
              <ScrollView horizontal>{STATUSES.slice(1).map(([k, lb]) => <Chip key={k} label={lb} on={l.status === k} onPress={() => setStatus(l.id, k)} />)}</ScrollView>
            </View>
          ) : null}
        </Card>
      ))}
    </Screen>
  );
}
