import { useState } from 'react';
import { Text, View } from 'react-native';
import { useLocalSearchParams } from 'expo-router';
import * as Linking from 'expo-linking';
import { Btn, Card, Field, Loading, Muted, Pill, Row, Screen, notify } from '../../components/ui';
import { api } from '../../lib/api';
import { useAuth } from '../../lib/auth';
import { useLoad } from '../../lib/useLoad';
import { C, inr } from '../../lib/theme';

export default function Quotation() {
  const { id } = useLocalSearchParams();
  const { user } = useAuth();
  const { data: q, reload } = useLoad(`quotations/${id}`);
  const [name, setName] = useState('');
  const [busy, setBusy] = useState(false);
  if (!q) return <Screen back title="Quotation"><Loading /></Screen>;
  const sign = async () => {
    setBusy(true);
    try { await api.post(`quotations/${id}/sign`, { name }); notify('Signed ✅', 'Thank you! Your project is booked.'); reload(); } catch (e) { notify('Error', e.message); } finally { setBusy(false); }
  };
  const rooms = {};
  q.items.forEach((it) => { (rooms[it.room || 'Items'] = rooms[it.room || 'Items'] || []).push(it); });
  const canSign = user?.app === 'customer' && q.status === 'sent';
  return (
    <Screen back title="Quotation" sub={`${q.number} · v${q.version}`}
      footer={canSign ? (
        <View>
          <Field placeholder="Type your full name to sign" value={name} onChangeText={setName} />
          <Btn title="✍ Approve & sign" onPress={sign} loading={busy} disabled={name.length < 3} />
        </View>
      ) : null}>
      <View style={{ flexDirection: 'row', justifyContent: 'space-between', marginBottom: 10 }}>
        <Pill status={q.status} />
        <Text style={{ color: C.blue, fontWeight: '700' }} onPress={() => Linking.openURL(q.pdf_url)}>Open PDF ↗</Text>
      </View>
      {Object.entries(rooms).map(([room, items]) => (
        <Card key={room}>
          <Text style={{ fontWeight: '800', color: C.ink, marginBottom: 4 }}>{room}</Text>
          {items.map((it, i) => (
            <View key={i} style={{ paddingVertical: 6, borderBottomWidth: 1, borderBottomColor: '#f0ebe2' }}>
              <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
                <Text style={{ color: C.ink, flex: 1, paddingRight: 8 }}>{it.description}</Text>
                <Text style={{ fontWeight: '700', color: C.ink }}>{inr(it.amount)}</Text>
              </View>
              <Muted>{+it.length_ft && +it.width_ft ? `${+it.length_ft} × ${+it.width_ft} ft = ` : ''}{+it.qty} {it.unit} × {inr(it.rate)}</Muted>
            </View>
          ))}
        </Card>
      ))}
      <Card>
        <Row left="Subtotal" right={inr(q.subtotal)} />
        {+q.discount ? <Row left="Discount" right={'-' + inr(q.discount)} /> : null}
        <Row left={`GST ${+q.gst_percent}%`} right={inr(q.gst)} />
        <Row left="Total" right={inr(q.total)} bold style={{ borderBottomWidth: 0 }} />
      </Card>
      {q.signed_name ? <Muted>Signed by {q.signed_name} on {q.signed_at}</Muted> : null}
      {q.terms ? <Muted style={{ marginTop: 8 }}>{q.terms}</Muted> : null}
    </Screen>
  );
}
