import { useMemo, useState } from 'react';
import { Pressable, ScrollView, Text, View } from 'react-native';
import { router, useLocalSearchParams } from 'expo-router';
import { Btn, Card, Chip, Field, H2, Label, Loading, Muted, Row, Screen, notify } from '../components/ui';
import { api } from '../lib/api';
import { useLoad } from '../lib/useLoad';
import { C, inr } from '../lib/theme';

export default function NewQuote() {
  const p = useLocalSearchParams();
  const { data: rates } = useLoad('rates');
  const [name, setName] = useState(p.name || '');
  const [room, setRoom] = useState('Kitchen');
  const [cat, setCat] = useState(null);
  const [rateItem, setRateItem] = useState(null);
  const [qty, setQty] = useState('');
  const [len, setLen] = useState('');
  const [wid, setWid] = useState('');
  const [lines, setLines] = useState([]);
  const [disc, setDisc] = useState('0');
  const [busy, setBusy] = useState(false);
  const cats = useMemo(() => [...new Set((rates?.items || []).map((r) => r.category))], [rates]);
  const gstp = rates?.gst_percent ?? 18;
  const sub = lines.reduce((s, l) => s + l.qty * l.rate, 0);
  const discount = Math.round((sub * (+disc || 0)) / 100);
  const gst = Math.round(((sub - discount) * gstp) / 100);

  const addLine = () => {
    if (!rateItem || !+qty) return;
    setLines([...lines, { room, rate_item_id: rateItem.id, description: rateItem.name, length_ft: +len || null, width_ft: +wid || null, qty: +qty, unit: rateItem.unit, rate: rateItem.rate }]);
    setQty(''); setLen(''); setWid('');
  };
  const save = async (send) => {
    setBusy(true);
    try {
      const r = await api.post('quotations', { lead_id: p.lead_id || null, customer_name: name, items: lines, discount_percent: +disc || 0, send: send ? 1 : 0 });
      notify(send ? 'Sent ✅' : 'Saved', `${r.quotation.number} · ${inr(r.quotation.total)}`);
      router.replace(`/quotation/${r.id}`);
    } catch (e) { notify('Error', e.message); } finally { setBusy(false); }
  };
  if (!rates) return <Screen back title="Quotation builder"><Loading /></Screen>;
  return (
    <Screen back title="Quotation builder" sub={name || 'New quotation'}
      footer={<View style={{ flexDirection: 'row', gap: 10 }}><Btn kind="light" title="Save draft" onPress={() => save(false)} loading={busy} disabled={!lines.length} style={{ flex: 1 }} /><Btn title="Send to customer" onPress={() => save(true)} loading={busy} disabled={!lines.length} style={{ flex: 1 }} /></View>}>
      <Field label="Customer name" value={name} onChangeText={setName} />
      <Card>
        <H2>+ Add room item</H2>
        <Field label="Room" value={room} onChangeText={setRoom} />
        <Label>Category</Label>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginBottom: 6 }}>{cats.map((c) => <Chip key={c} label={c} on={cat === c} onPress={() => { setCat(c); setRateItem(null); }} />)}</ScrollView>
        {cat ? (rates.items.filter((r) => r.category === cat).map((r) => (
          <Pressable key={r.id} onPress={() => setRateItem(r)} style={{ padding: 10, borderRadius: 10, borderWidth: 1, borderColor: rateItem?.id === r.id ? C.gold : C.line, marginBottom: 6, backgroundColor: rateItem?.id === r.id ? '#fff8ea' : '#fff' }}>
            <Text style={{ fontWeight: '700', color: C.ink }}>{r.name} — {inr(r.rate)}{r.rate_max ? '–' + inr(r.rate_max) : ''}/{r.unit}{r.needs_confirmation ? ' (confirm)' : ''}</Text>
            {r.description ? <Muted numberOfLines={2}>{r.description}</Muted> : null}
          </Pressable>
        ))) : null}
        <View style={{ flexDirection: 'row', gap: 10 }}>
          <View style={{ flex: 1 }}><Field label="Length (ft)" value={len} keyboardType="decimal-pad" onChangeText={(v) => { setLen(v); if (+v && +wid) setQty(String(Math.round(+v * +wid * 100) / 100)); }} /></View>
          <View style={{ flex: 1 }}><Field label="Width / height (ft)" value={wid} keyboardType="decimal-pad" onChangeText={(v) => { setWid(v); if (+len && +v) setQty(String(Math.round(+len * +v * 100) / 100)); }} /></View>
        </View>
        <Field label={`Quantity (${rateItem?.unit || 'sq ft'}) — L × W apne aap`} value={qty} onChangeText={setQty} keyboardType="decimal-pad" />
        <Btn kind="dark" title="Add item" onPress={addLine} disabled={!rateItem || !+qty} />
      </Card>
      {lines.length ? (
        <Card>
          {lines.map((l, i) => (
            <Pressable key={i} onLongPress={() => setLines(lines.filter((_, j) => j !== i))}>
              <Row left={`${l.room} — ${l.description}\n${l.length_ft && l.width_ft ? `${l.length_ft} × ${l.width_ft} ft = ` : ''}${l.qty} ${l.unit} × ${inr(l.rate)}`} right={inr(l.qty * l.rate)} />
            </Pressable>
          ))}
          <Muted style={{ marginVertical: 6 }}>Long-press an item to remove</Muted>
          <Row left="Subtotal" right={inr(sub)} />
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, marginTop: 8 }}>
            <Text style={{ color: C.ink }}>Discount %</Text>
            <Field value={disc} onChangeText={setDisc} keyboardType="decimal-pad" style={{ width: 80, paddingVertical: 6 }} />
            <Text style={{ color: C.ink, flex: 1, textAlign: 'right' }}>-{inr(discount)}</Text>
          </View>
          <Row left={`GST ${gstp}%`} right={inr(gst)} />
          <Row left="Total" right={inr(sub - discount + gst)} bold />
        </Card>
      ) : null}
    </Screen>
  );
}
