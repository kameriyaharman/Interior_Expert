import { useState } from 'react';
import { Image, Pressable, Text, View } from 'react-native';
import { useLocalSearchParams } from 'expo-router';
import * as Linking from 'expo-linking';
import { Btn, Card, Empty, Field, Loading, Muted, Pill, Screen, notify } from '../components/ui';
import { api } from '../lib/api';
import { useProject } from '../lib/useMyProject';
import { C } from '../lib/theme';

function DesignItem({ d, onDone }) {
  const [comment, setComment] = useState('');
  const [busy, setBusy] = useState(false);
  const act = async (action) => {
    if (action === 'changes' && !comment) return notify('Ask change', 'Write what you want changed in the comment box.');
    setBusy(true);
    try { await api.post(`designs3d/${d.id}/${action}`, { comment }); setComment(''); onDone(); } catch (e) { notify('Error', e.message); } finally { setBusy(false); }
  };
  return (
    <Card>
      {d.image ? (
        <Pressable onPress={() => Linking.openURL(d.image)}><Image source={{ uri: d.image }} style={{ width: '100%', height: 200, borderRadius: 10, backgroundColor: '#eee' }} /></Pressable>
      ) : <View style={{ height: 120, borderRadius: 10, backgroundColor: '#e9e2d6', alignItems: 'center', justifyContent: 'center' }}><Text style={{ fontSize: 40 }}>🎨</Text></View>}
      <View style={{ flexDirection: 'row', justifyContent: 'space-between', marginTop: 10 }}>
        <Text style={{ fontWeight: '800', color: C.ink, flex: 1 }}>{d.title} · v{d.version}</Text>
        <Pill status={d.status} label={d.status === 'changes' ? 'Changes asked' : undefined} />
      </View>
      {d.notes ? <Muted style={{ marginTop: 4 }}>{d.notes}</Muted> : null}
      <Text style={{ fontWeight: '700', color: C.ink, marginTop: 10 }}>💬 Comments</Text>
      {d.comments.map((c, i) => <Text key={i} style={{ color: C.ink, marginTop: 4 }}><Text style={{ fontWeight: '700' }}>{c.name}:</Text> {c.comment}</Text>)}
      <Field placeholder="Write a comment…" value={comment} onChangeText={setComment} style={{ marginTop: 8 }} />
      {d.status !== 'approved' ? (
        <View style={{ flexDirection: 'row', gap: 10 }}>
          <Btn kind="light" title="Ask change" onPress={() => act('changes')} loading={busy} style={{ flex: 1 }} />
          <Btn title="✓ Approve" onPress={() => act('approve')} loading={busy} style={{ flex: 1 }} />
        </View>
      ) : comment ? <Btn kind="light" title="Send comment" onPress={() => act('comment')} loading={busy} /> : null}
    </Card>
  );
}

export default function Designs3D() {
  const { pid } = useLocalSearchParams();
  const { project: p, loading, reload } = useProject(pid);
  return (
    <Screen back title="My designs" sub="3D for approval" refreshing={loading} onRefresh={reload}>
      {!p && loading ? <Loading /> : null}
      {p && !p.designs3d.length ? <Empty text="Your designer will upload 3D designs here for approval." /> : null}
      {(p?.designs3d || []).map((d) => <DesignItem key={d.id} d={d} onDone={reload} />)}
    </Screen>
  );
}
