import { useState } from 'react';
import { Platform, Text, View } from 'react-native';
import * as Linking from 'expo-linking';
import { router } from 'expo-router';
import { Btn, Card, Empty, ErrorBox, Field, Loading, Muted, Pill, Screen, notify } from '../../components/ui';
import { api } from '../../lib/api';
import { useAuth } from '../../lib/auth';
import { useProject } from '../../lib/useMyProject';
import { C, inr } from '../../lib/theme';

export default function Payments() {
  const { config } = useAuth();
  const { project: p, loading, error, reload } = useProject();
  const [payId, setPayId] = useState(null);
  const [utr, setUtr] = useState('');
  const [busy, setBusy] = useState(false);
  if (loading && !p) return <Screen title="Payments"><Loading /></Screen>;
  if (!p) return <Screen title="Payments"><ErrorBox error={error} /><Empty text="Payments appear here after your project is booked." /><Btn title="Book free site visit" onPress={() => router.push('/book-visit')} /></Screen>;
  const pay = p.payments;
  const upi = pay.upi_id || config?.upi_id;
  const openUpi = (m) => {
    setPayId(m.id);
    if (upi && Platform.OS !== 'web') {
      const url = `upi://pay?pa=${encodeURIComponent(upi)}&pn=${encodeURIComponent(config?.company_name || 'Interior Expert')}&am=${Math.round(m.amount)}&cu=INR&tn=${encodeURIComponent(p.code + ' ' + m.name)}`;
      Linking.openURL(url).catch(() => notify('UPI', 'No UPI app found. Pay to UPI ID: ' + upi));
    }
  };
  const submit = async () => {
    setBusy(true);
    try { const r = await api.post(`payments/${payId}/pay`, { reference: utr, method: 'UPI' }); notify('Payment noted', r.message); setPayId(null); setUtr(''); reload(); } catch (e) { notify('Error', e.message); } finally { setBusy(false); }
  };
  return (
    <Screen title="Payments" sub={`Project total ${inr(pay.total)}`} refreshing={loading} onRefresh={reload}>
      <Card style={{ flexDirection: 'row' }}>
        <View style={{ flex: 1 }}><Muted>Paid</Muted><Text style={{ fontSize: 20, fontWeight: '800', color: C.green }}>{inr(pay.paid)}</Text></View>
        <View style={{ flex: 1 }}><Muted>Balance</Muted><Text style={{ fontSize: 20, fontWeight: '800', color: C.ink }}>{inr(pay.balance)}</Text></View>
      </Card>
      {pay.milestones.map((m) => (
        <Card key={m.id}>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
            <View style={{ flex: 1 }}>
              <Text style={{ fontWeight: '700', color: C.ink }}>{m.name}</Text>
              <Muted>{m.note}{m.status === 'due' && m.due_label ? ` · Due ${m.due_label}` : ''}{m.status === 'paid' && m.paid_label ? ` · Paid ${m.paid_label}` : ''}</Muted>
            </View>
            <View style={{ alignItems: 'flex-end' }}>
              <Text style={{ fontWeight: '800', color: C.ink }}>{inr(m.amount)}</Text>
              <Pill status={m.status} label={m.status === 'due' && m.reference ? 'Verifying' : undefined} />
            </View>
          </View>
          {m.status === 'due' && !m.reference ? <Btn title={`Pay ${inr(m.amount)} via UPI`} onPress={() => openUpi(m)} style={{ marginTop: 10 }} /> : null}
          {payId === m.id ? (
            <View style={{ marginTop: 10 }}>
              {upi ? <Muted style={{ marginBottom: 6 }}>UPI ID: <Text style={{ fontWeight: '800', color: C.ink }}>{upi}</Text></Muted> : <Muted style={{ marginBottom: 6 }}>Ask the office for UPI / bank details.</Muted>}
              <Field placeholder="UPI transaction ID / UTR after paying" value={utr} onChangeText={setUtr} />
              <Btn kind="dark" title="I have paid" onPress={submit} loading={busy} disabled={utr.length < 6} />
            </View>
          ) : null}
        </Card>
      ))}
    </Screen>
  );
}
