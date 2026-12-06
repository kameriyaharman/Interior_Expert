import { Image, Pressable, ScrollView, Text, View } from 'react-native';
import { useLocalSearchParams } from 'expo-router';
import * as Linking from 'expo-linking';
import { Card, Empty, Loading, Muted, Screen } from '../components/ui';
import { useProject } from '../lib/useMyProject';
import { C } from '../lib/theme';

export default function Updates() {
  const { pid } = useLocalSearchParams();
  const { project: p, loading, reload } = useProject(pid);
  return (
    <Screen back title="Site updates" sub="Daily photos from your site" refreshing={loading} onRefresh={reload}>
      {!p && loading ? <Loading /> : null}
      {p && !p.updates.length ? <Empty text="No updates yet" /> : null}
      {(p?.updates || []).map((u) => (
        <Card key={u.id}>
          {u.photos.length ? (
            <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginBottom: 10 }}>
              {u.photos.map((ph) => (
                <Pressable key={ph} onPress={() => Linking.openURL(ph)}>
                  <Image source={{ uri: ph }} style={{ width: 220, height: 150, borderRadius: 10, marginRight: 8, backgroundColor: '#eee' }} />
                </Pressable>
              ))}
            </ScrollView>
          ) : null}
          <Text style={{ fontWeight: '700', color: C.ink }}>{u.text || u.stage}</Text>
          <Muted>{u.when}{u.by ? ` · ${u.by}` : ''}{u.photos.length ? ` · ${u.photos.length} photos` : ''}</Muted>
        </Card>
      ))}
    </Screen>
  );
}
