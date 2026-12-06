import { useEffect, useState } from 'react';
import { Image, Pressable, ScrollView, Text, View } from 'react-native';
import { useLocalSearchParams } from 'expo-router';
import { Btn, Card, Field, Label, Muted, Screen, notify } from '../../components/ui';
import ProjectPicker from '../../components/ProjectPicker';
import { api } from '../../lib/api';
import { pickPhotos, takePhoto } from '../../lib/photos';
import { C } from '../../lib/theme';

export default function DailyUpdate() {
  const params = useLocalSearchParams();
  const [pid, setPid] = useState(params.pid || null);
  const [stage, setStage] = useState('');
  const [progress, setProgress] = useState('');
  const [text, setText] = useState('');
  const [photos, setPhotos] = useState([]);
  const [busy, setBusy] = useState(false);
  useEffect(() => { if (params.pid) setPid(params.pid); }, [params.pid]);
  useEffect(() => {
    if (!pid) return;
    api.get(`projects/${pid}`).then((p) => { setStage(p.stage || ''); setProgress(String(p.progress ?? '')); }).catch(() => {});
  }, [pid]);
  const post = async () => {
    setBusy(true);
    try {
      const r = await api.upload(`projects/${pid}/updates`, { stage, progress, text }, { 'photos[]': photos });
      notify('Posted ✅', r.message);
      setText(''); setPhotos([]);
    } catch (e) { notify('Error', e.message); } finally { setBusy(false); }
  };
  return (
    <Screen title="Daily update" sub="Customer gets it in their app" footer={<Btn title="Post update (customer gets it)" onPress={post} loading={busy} disabled={!pid || (!text && !photos.length)} />}>
      <ProjectPicker value={pid} onChange={setPid} />
      <Card>
        <Field label="Stage" value={stage} onChangeText={setStage} placeholder="Carpentry — wardrobes" />
        <Field label="Progress %" value={progress} onChangeText={setProgress} keyboardType="number-pad" />
        <Field label="Work done today" value={text} onChangeText={setText} multiline placeholder="Master wardrobe shutters fixed, kids wardrobe carcass done" />
        <Label>Photos ({photos.length})</Label>
        <ScrollView horizontal style={{ marginBottom: 10 }}>
          {photos.map((p, i) => (
            <Pressable key={i} onPress={() => setPhotos(photos.filter((_, j) => j !== i))}>
              <Image source={{ uri: p.uri }} style={{ width: 80, height: 80, borderRadius: 8, marginRight: 8 }} />
            </Pressable>
          ))}
        </ScrollView>
        <View style={{ flexDirection: 'row', gap: 10 }}>
          <Btn kind="light" title="📷 Camera" onPress={async () => { const p = await takePhoto(); if (p) setPhotos([...photos, p]); }} style={{ flex: 1 }} />
          <Btn kind="light" title="🖼 Gallery" onPress={async () => setPhotos([...photos, ...(await pickPhotos())])} style={{ flex: 1 }} />
        </View>
        {photos.length ? <Muted style={{ marginTop: 6 }}>Tap a photo to remove it</Muted> : null}
      </Card>
    </Screen>
  );
}
