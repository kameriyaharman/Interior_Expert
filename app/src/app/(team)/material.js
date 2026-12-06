import { useEffect, useState } from 'react';
import { ScrollView, Text, View } from 'react-native';
import { useLocalSearchParams } from 'expo-router';
import { Btn, Card, Chip, Field, H2, Label, Muted, Pill, Screen, notify } from '../../components/ui';
import ProjectPicker from '../../components/ProjectPicker';
import { api } from '../../lib/api';
import { C } from '../../lib/theme';

const blank = () => ({ item: '', qty: '', unit: 'pcs', vendor_id: '' });

export default function Material() {
  const params = useLocalSearchParams();
  const [pid, setPid] = useState(params.pid || null);
  const [items, setItems] = useState([blank()]);
  const [neededBy, setNeededBy] = useState('');
  const [data, setData] = useState(null);
  const [busy, setBusy] = useState(false);
  useEffect(() => { if (params.pid) setPid(params.pid); }, [params.pid]);
  const load = () => pid && api.get(`materials?project_id=${pid}`).then(setData).catch(() => {});
  useEffect(() => { load(); }, [pid]); // eslint-disable-line react-hooks/exhaustive-deps
  const set = (i, k, v) => setItems(items.map((it, j) => (j === i ? { ...it, [k]: v } : it)));
  const send = async () => {
    setBusy(true);
    try { const r = await api.post('materials', { project_id: pid, items: items.filter((i) => i.item), needed_by: neededBy }); notify('Sent ✅', r.message); setItems([blank()]); load(); } catch (e) { notify('Error', e.message); } finally { setBusy(false); }
  };
  return (
    <Screen title="Material request" sub="Approval: owner">
      <ProjectPicker value={pid} onChange={setPid} />
      <Card>
        {items.map((it, i) => (
          <View key={i} style={{ borderBottomWidth: 1, borderBottomColor: '#f0ebe2', marginBottom: 10 }}>
            <Field label={`Item ${i + 1}`} value={it.item} onChangeText={(v) => set(i, 'item', v)} placeholder="HDHMR board 18 mm" />
            <View style={{ flexDirection: 'row', gap: 10 }}>
              <View style={{ flex: 1 }}><Field label="Qty" value={it.qty} onChangeText={(v) => set(i, 'qty', v)} keyboardType="decimal-pad" /></View>
              <View style={{ flex: 1 }}><Field label="Unit" value={it.unit} onChangeText={(v) => set(i, 'unit', v)} placeholder="sheets / pcs / sq ft" /></View>
            </View>
            {data?.vendors?.length ? (
              <>
                <Label>Vendor</Label>
                <ScrollView horizontal showsHorizontalScrollIndicator={false}>
                  {data.vendors.map((v) => <Chip key={v.id} label={v.name} on={String(it.vendor_id) === String(v.id)} onPress={() => set(i, 'vendor_id', v.id)} />)}
                </ScrollView>
              </>
            ) : null}
          </View>
        ))}
        <Btn kind="light" title="+ Add item" onPress={() => setItems([...items, blank()])} style={{ marginBottom: 10 }} />
        <Field label="Needed by (YYYY-MM-DD)" value={neededBy} onChangeText={setNeededBy} placeholder="2026-12-27" />
        <Btn title="Send request" onPress={send} loading={busy} disabled={!pid || !items.some((i) => i.item)} />
      </Card>
      <H2>Requests for this site</H2>
      {(data?.materials || []).map((m) => (
        <Card key={m.id} style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
          <View style={{ flex: 1 }}>
            <Text style={{ fontWeight: '700', color: C.ink }}>{m.item}</Text>
            <Muted>{+m.qty} {m.unit}{m.vendor_name ? ' · ' + m.vendor_name : ''}</Muted>
          </View>
          <Pill status={m.status} />
        </Card>
      ))}
      {data && !data.materials.length ? <Muted>No requests yet</Muted> : null}
    </Screen>
  );
}
