import { useEffect, useState } from 'react';
import { Text, View } from 'react-native';
import { useLocalSearchParams } from 'expo-router';
import { Btn, Card, Chip, Loading, Muted, Screen, notify } from '../components/ui';
import { api } from '../lib/api';
import { C, inr } from '../lib/theme';

const today = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };

export default function Attendance() {
  const { pid } = useLocalSearchParams();
  const [date] = useState(today());
  const [workers, setWorkers] = useState(null);
  const [att, setAtt] = useState({});
  const [busy, setBusy] = useState(false);
  useEffect(() => {
    api.get(`workers?project_id=${pid}&date=${date}`).then((r) => {
      setWorkers(r.workers);
      const a = {}; r.workers.forEach((w) => { if (w.att_status) a[w.id] = w.att_status; }); setAtt(a);
    }).catch((e) => notify('Error', e.message));
  }, [pid, date]);
  const cost = (workers || []).reduce((s, w) => s + (att[w.id] === 'present' ? +w.daily_wage : att[w.id] === 'half' ? Math.round(w.daily_wage / 2) : 0), 0);
  const save = async () => {
    setBusy(true);
    try {
      await api.post('attendance', { project_id: pid, date, entries: Object.entries(att).map(([worker_id, status]) => ({ worker_id, status })) });
      notify('Saved ✅', 'Attendance saved. Labour cost ' + inr(cost));
    } catch (e) { notify('Error', e.message); } finally { setBusy(false); }
  };
  return (
    <Screen back title="Worker attendance" sub={`Today · ${date}`} footer={<View style={{ flexDirection: 'row', alignItems: 'center' }}><Text style={{ flex: 1, fontWeight: '800', color: C.ink }}>Today’s labour cost {inr(cost)}</Text><Btn title="Save" onPress={save} loading={busy} /></View>}>
      {!workers ? <Loading /> : null}
      {(workers || []).map((w) => (
        <Card key={w.id}>
          <Text style={{ fontWeight: '700', color: C.ink }}>{w.name}</Text>
          <Muted>{w.trade} · {inr(w.daily_wage)}/day</Muted>
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', marginTop: 8 }}>
            {[['present', 'Present'], ['half', 'Half day'], ['absent', 'Absent']].map(([k, l]) => <Chip key={k} label={l} on={att[w.id] === k} onPress={() => setAtt({ ...att, [w.id]: k })} />)}
          </View>
        </Card>
      ))}
    </Screen>
  );
}
