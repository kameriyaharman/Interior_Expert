import { useState } from 'react';
import { Text, View } from 'react-native';
import { router, useLocalSearchParams } from 'expo-router';
import { Btn, Card, Loading, Muted, Row, Screen, notify } from '../../components/ui';
import { DesignImage } from '../../components/DesignCard';
import { api } from '../../lib/api';
import { useAuth } from '../../lib/auth';
import { useLoad } from '../../lib/useLoad';
import { C } from '../../lib/theme';

export default function DesignDetail() {
  const { id } = useLocalSearchParams();
  const { user } = useAuth();
  const { data: d, setData } = useLoad(`designs/${id}`);
  const [busy, setBusy] = useState(false);
  if (!d) return <Screen back title="Design detail"><Loading /></Screen>;
  const save = async () => {
    try { const r = await api.post(`designs/${id}/save`); setData({ ...d, saved: r.saved }); } catch (e) { notify('Error', e.message); }
  };
  const want = async () => {
    if (!user) return router.push('/login');
    setBusy(true);
    try { const r = await api.post(`designs/${id}/interest`); notify('Thank you', r.message); } catch (e) { notify('Error', e.message); } finally { setBusy(false); }
  };
  return (
    <Screen back title="Design detail" sub={d.title}
      footer={<View style={{ flexDirection: 'row', gap: 10 }}>
        <Btn kind="dark" title={d.saved ? '♥ Saved' : '♡ Save'} onPress={save} style={{ flex: 1 }} />
        <Btn title="Want this design" onPress={want} loading={busy} style={{ flex: 2 }} />
      </View>}>
      <DesignImage d={d} height={230} radius={14} />
      <Card style={{ marginTop: 14 }}>
        <Text style={{ fontSize: 18, fontWeight: '800', color: C.ink }}>{d.title}</Text>
        {d.size_text ? <Muted style={{ marginBottom: 8 }}>{d.size_text}</Muted> : null}
        {d.material ? <Row left="Material" right={d.material} /> : null}
        {d.finish ? <Row left="Finish" right={d.finish} /> : null}
        {d.hardware ? <Row left="Hardware" right={d.hardware} /> : null}
        {d.cost_label ? <Row left="Approx cost" right={d.cost_label} bold /> : null}
        {d.delivery ? <Row left="Delivery" right={d.delivery} /> : null}
      </Card>
      <Btn kind="light" title="📐 Book free site visit" onPress={() => router.push('/book-visit')} />
    </Screen>
  );
}
