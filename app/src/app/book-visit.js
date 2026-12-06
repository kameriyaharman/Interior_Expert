import { useMemo, useState, useEffect } from 'react';
import { Text, View } from 'react-native';
import * as DocumentPicker from 'expo-document-picker';
import { router, useLocalSearchParams } from 'expo-router';
import { Btn, Card, Chip, Field, Label, Muted, Screen, notify } from '../components/ui';
import { api } from '../lib/api';
import { useAuth } from '../lib/auth';
import { C } from '../lib/theme';

function nextDays(n) {
  const out = [];
  for (let i = 1; i <= n; i++) {
    const d = new Date(); d.setDate(d.getDate() + i);
    out.push({ iso: `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`, label: d.toLocaleDateString('en-IN', { weekday: 'short', day: 'numeric' }) });
  }
  return out;
}

export default function BookVisit() {
  const p = useLocalSearchParams();
  const { user, config } = useAuth();
  const days = useMemo(() => nextDays(7), []);
  const slots = config?.visit_slots?.length ? config.visit_slots : ['11:00 AM', '2:00 PM', '5:00 PM'];
  const [name, setName] = useState(user?.name || '');
  useEffect(() => { if (user?.name) setName((n) => n || user.name); }, [user?.name]);
  const [address, setAddress] = useState('');
  const [date, setDate] = useState(days[0].iso);
  const [time, setTime] = useState(slots[0]);
  const [file, setFile] = useState(null);
  const [busy, setBusy] = useState(false);

  if (!user) return <Screen back title="Book site visit"><Card><Muted>Please login first.</Muted><Btn title="Login" onPress={() => router.push('/login')} style={{ marginTop: 10 }} /></Card></Screen>;

  const pick = async () => {
    const r = await DocumentPicker.getDocumentAsync({ type: ['image/*', 'application/pdf'], copyToCacheDirectory: true });
    if (!r.canceled && r.assets?.[0]) setFile(r.assets[0]);
  };
  const submit = async () => {
    setBusy(true);
    try {
      const r = await api.upload('visits', { name, address, visit_date: date, visit_time: time, home_type: p.home_type, needs: p.needs, estimate: p.estimate, budget_min: p.budget_min, budget_max: p.budget_max }, { floor_plan: file ? [file] : [] });
      notify('Visit booked ✅', r.message);
      router.replace('/(customer)/project');
    } catch (e) { notify('Error', e.message); } finally { setBusy(false); }
  };
  return (
    <Screen back title="Book site visit" sub="Free · no obligation" footer={<Btn title="Confirm visit" onPress={submit} loading={busy} disabled={!address || !name} />}>
      <Card>
        <Field label="Your name" value={name} onChangeText={setName} />
        <Field label="Property" placeholder="Flat 702, Green Valley, Baner, Pune" value={address} onChangeText={setAddress} multiline />
        <Label>Pick a date</Label>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap' }}>{days.map((d) => <Chip key={d.iso} label={d.label} on={date === d.iso} onPress={() => setDate(d.iso)} />)}</View>
        <Label style={{ marginTop: 6 }}>Time</Label>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap' }}>{slots.map((t) => <Chip key={t} label={t} on={time === t} onPress={() => setTime(t)} />)}</View>
        <Label style={{ marginTop: 6 }}>Upload floor plan (optional)</Label>
        <Btn kind="light" title={file ? '📎 ' + (file.name || 'File selected') : '⬆ Photo / PDF'} onPress={pick} />
        {p.estimate ? <Text style={{ marginTop: 12, color: C.gold, fontWeight: '700' }}>Your estimate: {p.estimate}</Text> : null}
      </Card>
    </Screen>
  );
}
